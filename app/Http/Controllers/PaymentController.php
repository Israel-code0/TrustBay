<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\OrderPaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // Paystack sends the buyer back here after paying
    public function callback(Request $request, OrderPaymentService $payments)
    {
        $reference = (string) ($request->query('reference') ?? $request->query('trxref'));

        $payment = Payment::with('order')->where('reference', $reference)->first();

        abort_unless($payment && $payment->order->buyer_id === $request->user()->id, 404);

        $payment = $payments->confirm($payment->reference);
        $order = $payment->order->fresh();

        if ($payment->status === 'success') {
            return redirect()->route('orders.show', $order)
                ->with('status', 'Payment received. The seller can now confirm your order.');
        }

        return redirect()->route('orders.show', $order)
            ->withErrors(['order' => 'We have not received your payment yet. If you were charged, refresh this page in a minute. Otherwise tap "Pay now" to try again.']);
    }
}