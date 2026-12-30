<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\OrderPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaystackWebhookController extends Controller
{
    public function handle(Request $request, OrderPaymentService $payments)
    {
        $raw = $request->getContent();
        $legacy = $request->header('X-Paystack-Signature');
        $modern = $request->header('Paystack-Signature');

        // Paystack always signs its webhooks
        if (! $legacy && ! $modern) {
            abort(401);
        }

        if ($legacy) {
            $expected = hash_hmac('sha512', $raw, (string) config('services.paystack.secret'));

            if (! hash_equals($expected, $legacy)) {
                abort(401);
            }
        }

        $event = json_decode($raw, true) ?: [];
        $name = (string) ($event['event'] ?? '');

        Log::info('Paystack webhook received', [
            'event' => $name,
            'reference' => $event['data']['reference'] ?? $event['data']['transaction_reference'] ?? null,
        ]);

        // Never trust the webhook body: for every event we ask Paystack directly
        if ($name === 'charge.success') {
            $reference = $event['data']['reference'] ?? null;

            if (is_string($reference) && $reference !== '') {
                $payments->confirm($reference);
            }
        } elseif (str_starts_with($name, 'refund.')) {
            $transaction = $event['data']['transaction_reference'] ?? null;

            if (is_string($transaction) && $transaction !== '') {
                $payment = Payment::where('reference', $transaction)->first();

                if ($payment) {
                    $payments->syncRefund($payment);
                }
            }
        }

        return response('ok', 200);
    }
}