<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class OrderPaymentService
{
    public const PAYMENT_WINDOW_MINUTES = 30;

    public function __construct(private PaystackService $paystack)
    {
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

    public function refund(Payment $payment, ?string $note = null): void
    {
        if ($payment->status !== 'success' || $payment->refund_status === 'pending') {
            return;
        }

        try {
            $this->paystack->refund($payment->reference);

            $payment->update([
                'refund_status' => 'pending',
                'refund_requested_at' => now(),
                'refund_note' => $note,
            ]);
        } catch (Throwable $e) {
            Log::error('Refund request failed', ['reference' => $payment->reference, 'error' => $e->getMessage()]);

            $payment->update([
                'refund_status' => 'failed',
                'refund_requested_at' => now(),
                'refund_note' => Str::limit($e->getMessage(), 250),
            ]);
        }
    }

    public function refundOrder(Order $order): void
    {
        foreach ($order->payments()->where('status', 'success')->get() as $payment) {
            $this->refund($payment, 'Order cancelled');
        }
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