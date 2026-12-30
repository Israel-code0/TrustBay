<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaystackService
{
    private function http(): PendingRequest
    {
        $secret = config('services.paystack.secret');

        if (! $secret) {
            throw new RuntimeException('Paystack secret key is not set in .env');
        }

        return Http::withToken($secret)
            ->acceptJson()
            ->timeout(20)
            ->baseUrl(rtrim(config('services.paystack.base_url'), '/'));
    }

    /** Returns the Paystack page the buyer should be sent to. */
    public function initialize(string $email, int $amountKobo, string $currency, string $reference, string $callbackUrl, array $metadata = []): string
    {
        $response = $this->http()->post('/transaction/initialize', [
            'email' => $email,
            'amount' => $amountKobo,
            'currency' => $currency,
            'reference' => $reference,
            'callback_url' => $callbackUrl,
            'metadata' => $metadata,
        ]);

        if (! $response->successful() || ! $response->json('status') || ! $response->json('data.authorization_url')) {
            throw new RuntimeException('Paystack could not start the payment: ' . ($response->json('message') ?? $response->status()));
        }

        return $response->json('data.authorization_url');
    }

    /** Asks Paystack what really happened to this payment. */
    public function verify(string $reference): array
    {
        $response = $this->http()->get('/transaction/verify/' . rawurlencode($reference));

        if (! $response->successful()) {
            throw new RuntimeException('Paystack verify failed: ' . ($response->json('message') ?? $response->status()));
        }

        return $response->json('data') ?? [];
    }

    /** Requests a full refund of a successful transaction. */
    public function refund(string $reference): array
    {
        $response = $this->http()->post('/refund', ['transaction' => $reference]);

        if (! $response->successful() || ! $response->json('status')) {
            throw new RuntimeException('Paystack refund failed: ' . ($response->json('message') ?? $response->status()));
        }

        return $response->json('data') ?? [];
    }
}