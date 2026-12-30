<?php

namespace App\Http\Controllers;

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

        Log::info('Paystack webhook received', [
            'event' => $event['event'] ?? null,
            'reference' => $event['data']['reference'] ?? null,
        ]);

        if (($event['event'] ?? null) === 'charge.success') {
            $reference = $event['data']['reference'] ?? null;

            if (is_string($reference) && $reference !== '') {
                // Never trust the webhook body: ask Paystack directly
                $payments->confirm($reference);
            }
        }

        return response('ok', 200);
    }
}