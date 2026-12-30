<?php

namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LedgerService
{
    public const EXTERNAL = 'external_cash';      // money outside the platform: Paystack (shown as the opposite of cash held)
    public const ESCROW = 'escrow';               // paid orders not yet delivered
    public const SELLER = 'seller_balance';       // released to sellers, per seller
    public const COMMISSION = 'commission';       // the platform's earnings
    public const WALLETS = 'buyer_wallets';       // wallet credit owed to buyers
    public const REFUNDS_OWED = 'refunds_owed';   // failed card refunds still owed to buyers
    public const PROMOTIONS = 'promotions';       // credit given away by admins (shows as a negative number)

    public const LABELS = [
        self::EXTERNAL => 'Paystack (cash)',
        self::ESCROW => 'Held in escrow',
        self::SELLER => 'Seller balance',
        self::COMMISSION => 'Commission',
        self::WALLETS => 'Buyer wallets',
        self::REFUNDS_OWED => 'Refunds owed',
        self::PROMOTIONS => 'Promotions (given away)',
    ];

    /**
     * Record one transaction. The legs must add up to zero.
     * Using the same key twice does nothing the second time.
     *
     * @param array<int, array{account: string, user_id?: ?string, amount: int}> $legs
     */
    public function post(string $key, string $type, array $legs, string $description, ?string $orderId = null, ?int $paymentId = null, string $currency = 'NGN'): LedgerTransaction
    {
        $sum = 0;

        foreach ($legs as $leg) {
            if (! is_int($leg['amount'])) {
                throw new InvalidArgumentException('Ledger amounts must be whole kobo.');
            }
            $sum += $leg['amount'];
        }

        if ($sum !== 0) {
            throw new InvalidArgumentException("Ledger transaction does not balance (off by {$sum} kobo).");
        }

        return DB::transaction(function () use ($key, $type, $legs, $description, $orderId, $paymentId, $currency) {
            $existing = LedgerTransaction::where('idempotency_key', $key)->first();

            if ($existing) {
                return $existing;
            }

            $txn = LedgerTransaction::create([
                'idempotency_key' => $key,
                'type' => $type,
                'order_id' => $orderId,
                'payment_id' => $paymentId,
                'description' => Str::limit($description, 250, ''),
            ]);

            foreach ($legs as $leg) {
                if ($leg['amount'] === 0) {
                    continue;
                }

                $txn->entries()->create([
                    'account' => $leg['account'],
                    'user_id' => $leg['user_id'] ?? null,
                    'amount' => $leg['amount'],
                    'currency' => $currency,
                ]);
            }

            return $txn;
        });
    }

    /** Move an amount from one account to another. */
    public function transfer(string $key, string $type, string $from, string $to, int $kobo, string $description, ?string $orderId = null, ?int $paymentId = null): LedgerTransaction
    {
        if ($kobo < 1) {
            throw new InvalidArgumentException('A transfer must be a positive amount.');
        }

        return $this->post($key, $type, [
            ['account' => $from, 'amount' => -$kobo],
            ['account' => $to, 'amount' => $kobo],
        ], $description, $orderId, $paymentId);
    }

    /** Balance in kobo. Without a user it covers the whole account. */
    public function balance(string $account, ?string $userId = null, string $currency = 'NGN'): int
    {
        return (int) LedgerEntry::where('account', $account)
            ->where('currency', $currency)
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->sum('amount');
    }

    // A card payment arrived: it is now held in escrow
    public function paymentReceived(Payment $payment): void
    {
        $order = $payment->order;

        $this->transfer(
            'payment_in:' . $payment->id,
            'payment_received',
            self::EXTERNAL,
            self::ESCROW,
            $payment->amount,
            'Card payment for ' . $order->order_number,
            $order->id,
            $payment->id
        );
    }

    // An order was paid from the buyer's wallet: it is now held in escrow
    public function walletPaidOrder(Order $order, int $kobo): void
    {
        $this->transfer(
            'wallet_in:order:' . $order->id,
            'wallet_payment',
            self::WALLETS,
            self::ESCROW,
            $kobo,
            'Wallet payment for ' . $order->order_number,
            $order->id
        );
    }

    // A cancelled order was refunded into the buyer's wallet
    public function refundToWallet(Order $order, int $kobo): void
    {
        $this->transfer(
            'refund_wallet:order:' . $order->id,
            'refund_to_wallet',
            self::ESCROW,
            self::WALLETS,
            $kobo,
            'Wallet refund for ' . $order->order_number,
            $order->id
        );
    }

    // The order was delivered: pay the seller and take the commission
    public function release(Order $order, int $grossKobo, int $feeKobo): void
    {
        $net = $grossKobo - $feeKobo;

        $this->post('release:order:' . $order->id, 'order_release', [
            ['account' => self::ESCROW, 'amount' => -$grossKobo],
            ['account' => self::SELLER, 'user_id' => $order->seller_id, 'amount' => $net],
            ['account' => self::COMMISSION, 'amount' => $feeKobo],
        ], 'Sale ' . $order->order_number . ': ' . Money::naira($grossKobo) . ' less ' . Money::naira($feeKobo) . ' fee', $order->id);
    }

    /**
     * Keep the ledger in step with a card refund's status.
     * Safe to call any number of times: it only moves the money if its position changed.
     */
    public function syncRefundPosition(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if (! $locked) {
                return;
            }

            $target = match ($locked->refund_status) {
                'pending', 'processing', 'processed', 'needs_attention' => 'external', // Paystack takes it from your balance at once
                'failed' => 'owed',                                                    // the money is back, but still owed to the buyer
                'converted' => 'wallet',
                default => null,
            };

            $from = $locked->refund_ledger_position ?? 'escrow';

            if ($target === null || $from === $target) {
                return;
            }

            $accounts = [
                'escrow' => self::ESCROW,
                'external' => self::EXTERNAL,
                'owed' => self::REFUNDS_OWED,
                'wallet' => self::WALLETS,
            ];

            $order = Order::find($locked->order_id);

            $this->transfer(
                'refund_move:' . $locked->id . ':' . Str::uuid(),
                'refund_move',
                $accounts[$from],
                $accounts[$target],
                $locked->amount,
                'Card refund for ' . ($order?->order_number ?? 'order') . ': ' . $from . ' to ' . $target,
                $locked->order_id,
                $locked->id
            );

            $locked->forceFill(['refund_ledger_position' => $target])->save();
        });
    }
}