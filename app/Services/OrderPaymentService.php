<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class OrderPaymentService
{
    public const PAYMENT_WINDOW_MINUTES = 30;

    // Refund states where nothing more should be requested
    private const REFUND_SETTLED_OR_RUNNING = ['pending', 'processing', 'processed', 'needs_attention', 'converted'];

    public function __construct(
        private PaystackService $paystack,
        private WalletService $wallet,
        private LedgerService $ledger,
    ) {
    }

    public function amountKobo(Order $order): int
    {
        return (int) round(((float) $order->total) * 100);
    }

    /** Creates a payment attempt and returns the Paystack URL to send the buyer to. */
    public function start(Order $order): string
    {
        $reference = 'TB-' . $order->order_number . '-' . Str::upper(Str::random(6));

        // Saved before calling Paystack, so a fast webhook always finds it
        $payment = $order->payments()->create([
            'reference' => $reference,
            'amount' => $this->amountKobo($order),
            'currency' => $order->currency,
            'status' => 'initiated',
        ]);

        try {
            return $this->paystack->initialize(
                $order->buyer->email,
                $payment->amount,
                $payment->currency,
                $reference,
                route('payments.callback'),
                ['order_id' => $order->id, 'order_number' => $order->order_number]
            );
        } catch (Throwable $e) {
            $payment->update(['status' => 'failed', 'gateway_response' => Str::limit($e->getMessage(), 200)]);

            throw $e;
        }
    }

    /**
     * Ask Paystack about this payment and update our records.
     * Safe to call many times: the callback, the webhook and the expiry check all use it.
     */
    public function confirm(string $reference): ?Payment
    {
        $payment = Payment::where('reference', $reference)->first();

        if (! $payment) {
            return null;
        }

        if ($payment->status === 'success') {
            return $payment;
        }

        try {
            $data = $this->paystack->verify($reference);
        } catch (Throwable $e) {
            Log::warning('Could not verify Paystack payment', ['reference' => $reference, 'error' => $e->getMessage()]);

            return $payment;
        }

        $paystackStatus = $data['status'] ?? null;

        if ($paystackStatus === 'success') {
            $this->recordSuccess($payment, $data);
        } elseif ($paystackStatus === 'failed' && $payment->status === 'initiated') {
            $payment->update([
                'status' => 'failed',
                'gateway_response' => Str::limit($data['gateway_response'] ?? 'Payment failed', 200),
            ]);
        }

        return $payment->fresh();
    }

    private function recordSuccess(Payment $payment, array $data): void
    {
        $needsRefund = false;

        DB::transaction(function () use ($payment, $data, &$needsRefund) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($payment->status === 'success') {
                return;
            }

            $order = Order::whereKey($payment->order_id)->lockForUpdate()->first();

            // Never trust the status alone: the amount and currency must match what we charged
            $amountOk = (int) ($data['amount'] ?? -1) === $payment->amount;
            $currencyOk = strtoupper((string) ($data['currency'] ?? '')) === $payment->currency;

            if (! $amountOk || ! $currencyOk) {
                $payment->update([
                    'status' => 'flagged',
                    'gateway_response' => 'Amount or currency did not match',
                ]);

                Log::critical('Paystack payment does not match the order', [
                    'reference' => $payment->reference,
                    'expected' => $payment->amount . ' ' . $payment->currency,
                    'received' => ($data['amount'] ?? '?') . ' ' . ($data['currency'] ?? '?'),
                ]);

                return;
            }

            $payment->update([
                'status' => 'success',
                'channel' => $data['channel'] ?? null,
                'paystack_transaction_id' => isset($data['id']) ? (string) $data['id'] : null,
                'gateway_response' => Str::limit($data['gateway_response'] ?? 'Successful', 200),
                'paid_at' => now(),
            ]);

            // The money is in: record it, held in escrow
            $this->ledger->paymentReceived($payment);

            if ($order->status === 'awaiting_payment') {
                // The seller's clock starts now, not when the order was placed
                $start = now()->startOfDay();

                $order->update([
                    'status' => 'pending',
                    'paid_at' => now(),
                    'payment_expires_at' => null,
                    'ready_from' => $start->copy()->addDays($order->ready_min_days)->toDateString(),
                    'ready_to' => $start->copy()->addDays($order->ready_max_days)->toDateString(),
                ]);
            } else {
                // Paid after the order expired or was cancelled, or paid twice
                $needsRefund = true;
            }
        });

        if ($needsRefund) {
            $this->refund($payment->fresh(), 'Payment arrived after the order was closed');
        }
    }

    /** Asks Paystack to return a payment to the buyer's card or bank. */
    public function refund(Payment $payment, ?string $note = null): void
    {
        if ($payment->status !== 'success' || in_array($payment->refund_status, self::REFUND_SETTLED_OR_RUNNING, true)) {
            return;
        }

        // Our own reference: asking twice can never create two refunds
        $refundReference = 'RF-' . $payment->reference;

        $payment->update([
            'refund_reference' => $refundReference,
            'refund_requested_at' => now(),
            'refund_note' => $note,
        ]);

        try {
            $data = $this->paystack->refund($payment->reference, $refundReference, $note);

            $this->applyRefundData($payment, $data);
        } catch (Throwable $e) {
            Log::error('Refund request failed', ['reference' => $payment->reference, 'error' => $e->getMessage()]);

            // The request may have gone through even though we never heard back
            try {
                $existing = $this->paystack->fetchRefund($refundReference);
            } catch (Throwable) {
                $existing = null;
            }

            if ($existing) {
                $this->applyRefundData($payment, $existing);

                return;
            }

            $payment->update([
                'refund_status' => 'failed',
                'refund_updated_at' => now(),
                'refund_note' => Str::limit($e->getMessage(), 250),
            ]);

            $this->ledger->syncRefundPosition($payment);
        }
    }

    /** Copies Paystack's view of a refund into our records. */
    private function applyRefundData(Payment $payment, array $data): void
    {
        $map = [
            'pending' => 'pending',
            'processing' => 'processing',
            'processed' => 'processed',
            'failed' => 'failed',
            'needs-attention' => 'needs_attention',
        ];

        $status = $map[$data['status'] ?? 'pending'] ?? 'pending';

        $updates = [
            'refund_status' => $status,
            'refund_updated_at' => now(),
        ];

        if (isset($data['id'])) {
            $updates['refund_paystack_id'] = (string) $data['id'];
        }

        if (! empty($data['expected_at'])) {
            try {
                $updates['refund_expected_at'] = Carbon::parse($data['expected_at']);
            } catch (Throwable) {
                // An unreadable date is not worth failing over
            }
        }

        if ($status === 'failed' && ! empty($data['reason'])) {
            $updates['refund_note'] = Str::limit((string) $data['reason'], 250);
        }

        $payment->update($updates);

        // Keep the ledger in step with where the refund money now is
        $this->ledger->syncRefundPosition($payment);
    }

    /**
     * Ask Paystack where a refund stands now.
     * Returns the refund status, or the current one when it cannot be tracked.
     */
    public function syncRefund(Payment $payment): ?string
    {
        if (! $payment->refund_reference || $payment->refund_status === 'converted') {
            return $payment->refund_status;
        }

        try {
            $data = $this->paystack->fetchRefund($payment->refund_reference);
        } catch (Throwable $e) {
            Log::warning('Could not sync refund', ['reference' => $payment->reference, 'error' => $e->getMessage()]);

            return $payment->refund_status;
        }

        if ($data) {
            $this->applyRefundData($payment, $data);
        }

        return $payment->fresh()->refund_status;
    }

    public function refundOrder(Order $order): void
    {
        foreach ($order->payments()->where('status', 'success')->get() as $payment) {
            $this->refund($payment, 'Order cancelled');
        }
    }

    /**
     * Refund an order to the buyer's wallet.
     * Call inside a transaction, with the order already locked.
     */
    public function claimWalletRefund(Order $locked): void
    {
        $kobo = $locked->paid_kobo;

        if ($kobo < 1 || $locked->refund_method !== null) {
            return;
        }

        $this->wallet->credit(
            $locked->buyer,
            $kobo,
            'refund_credit',
            'refund:order:' . $locked->id,
            'Refund for ' . $locked->order_number,
            $locked
        );

        $this->ledger->refundToWallet($locked, $kobo);

        $locked->update(['refund_method' => 'wallet', 'refunded_at' => now()]);
    }

    /**
     * Reserve the card refund choice. Returns the payment to refund once the transaction is done.
     * Call inside a transaction, with the order already locked.
     */
    public function claimCardRefund(Order $locked): ?Payment
    {
        if ($locked->refund_method !== null) {
            return null;
        }

        $payment = $locked->payments->where('status', 'success')->sortBy('paid_at')->first();

        if (! $payment) {
            return null;
        }

        $locked->update(['refund_method' => 'card', 'refunded_at' => now()]);

        return $payment;
    }

    /**
     * Admin fallback: the card refund failed, so credit the buyer's wallet instead.
     * Only possible for a refund that Paystack reports as failed.
     */
    public function convertFailedRefundToWallet(Payment $payment): bool
    {
        return DB::transaction(function () use ($payment) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            $order = Order::whereKey($payment->order_id)->lockForUpdate()->first();

            if ($payment->status !== 'success' || $payment->refund_status !== 'failed' || $order->refund_method === 'wallet') {
                return false;
            }

            $this->wallet->credit(
                $order->buyer,
                $payment->amount,
                'refund_credit',
                'refund:order:' . $order->id,
                'Refund for ' . $order->order_number,
                $order
            );

            $order->update(['refund_method' => 'wallet', 'refunded_at' => now()]);

            $payment->update([
                'refund_status' => 'converted',
                'refund_updated_at' => now(),
                'refund_note' => Str::limit(trim(($payment->refund_note ?? '') . ' | Converted to wallet credit'), 250),
            ]);

            // The money moves from "refunds owed" to the buyer wallets
            $this->ledger->syncRefundPosition($payment);

            return true;
        });
    }

    /** Cancels an unpaid order whose time ran out, unless Paystack says it was actually paid. */
    public function expire(Order $order): void
    {
        foreach ($order->payments()->where('status', 'initiated')->get() as $payment) {
            $this->confirm($payment->reference);
        }

        $order->refresh();

        if ($order->status !== 'awaiting_payment') {
            return;
        }

        DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'awaiting_payment') {
                return;
            }

            $locked->update([
                'status' => 'cancelled',
                'cancelled_by' => 'system',
                'cancelled_at' => now(),
                'payment_expires_at' => null,
            ]);

            $locked->releaseStock();
        });
    }

    public function expireDueForListing(Listing $listing): void
    {
        Order::where('listing_id', $listing->id)
            ->where('status', 'awaiting_payment')
            ->where('payment_expires_at', '<', now())
            ->get()
            ->each(fn (Order $order) => $this->expire($order));
    }

    public function expireAllDue(): int
    {
        $orders = Order::where('status', 'awaiting_payment')
            ->where('payment_expires_at', '<', now())
            ->get();

        $orders->each(fn (Order $order) => $this->expire($order));

        return $orders->count();
    }
}