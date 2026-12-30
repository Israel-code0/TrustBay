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

    /**
     * Requests a full refund of a successful transaction.
     * Our own refund reference makes this safe to repeat: Paystack never creates two refunds with the same one.
     */
    public function refund(string $transactionReference, string $refundReference, ?string $merchantNote = null): array
    {
        $payload = array_filter([
            'transaction' => $transactionReference,
            'reference' => $refundReference,
            'merchant_note' => $merchantNote,
        ], fn ($value) => $value !== null && $value !== '');

        $response = $this->http()->post('/refund', $payload);

        // 409 means a refund with this reference already exists: not a failure, so read its state
        if ($response->status() === 409) {
            $existing = $this->fetchRefund($refundReference);

            if ($existing) {
                return $existing;
            }
        }

        if (! $response->successful() || ! $response->json('status')) {
            throw new RuntimeException('Paystack refund failed: ' . ($response->json('message') ?? $response->status()));
        }

        return $response->json('data') ?? [];
    }

    /** Looks up one refund by our own refund reference. Returns null if Paystack has none. */
    public function fetchRefund(string $refundReference): ?array
    {
        $response = $this->http()->get('/refund', ['reference' => $refundReference]);

        if (! $response->successful()) {
            throw new RuntimeException('Paystack refund lookup failed: ' . ($response->json('message') ?? $response->status()));
        }

        $items = $response->json('data') ?? [];

        return $items[0] ?? null;
    }
}