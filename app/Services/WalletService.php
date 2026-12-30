<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\WalletEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class WalletService
{
    /** Balance in kobo, worked out from the history. */
    public function balance(User $user, string $currency = 'NGN'): int
    {
        return (int) WalletEntry::where('user_id', $user->id)
            ->where('currency', $currency)
            ->sum('amount');
    }

    public function format(int $kobo, string $currency = 'NGN'): string
    {
        $symbol = $currency === 'NGN' ? '₦' : $currency . ' ';

        return $symbol . number_format($kobo / 100, 2);
    }

    /** Adds money. Calling it twice with the same key does nothing the second time. */
    public function credit(
        User $user,
        int $amountKobo,
        string $type,
        string $key,
        string $description,
        ?Order $order = null,
        string $currency = 'NGN',
        ?string $createdBy = null,
        ?string $reason = null,
    ): WalletEntry {
        if ($amountKobo < 1) {
            throw new InvalidArgumentException('A credit must be a positive amount.');
        }

        return DB::transaction(function () use ($user, $amountKobo, $type, $key, $description, $order, $currency, $createdBy, $reason) {
            // Locking the user makes this person's wallet changes happen one at a time
            User::whereKey($user->id)->lockForUpdate()->first();

            return WalletEntry::where('idempotency_key', $key)->first()
                ?? WalletEntry::create([
                    'user_id' => $user->id,
                    'type' => $type,
                    'amount' => $amountKobo,
                    'currency' => $currency,
                    'order_id' => $order?->id,
                    'created_by' => $createdBy,
                    'description' => $description,
                    'reason' => $reason,
                    'idempotency_key' => $key,
                ]);
        });
    }

    /** Spends money. Refuses if the balance is too low. */
    public function debit(User $user, int $amountKobo, string $key, string $description, ?Order $order = null, string $currency = 'NGN'): WalletEntry
    {
        if ($amountKobo < 1) {
            throw new InvalidArgumentException('A debit must be a positive amount.');
        }

        return DB::transaction(function () use ($user, $amountKobo, $key, $description, $order, $currency) {
            User::whereKey($user->id)->lockForUpdate()->first();

            $existing = WalletEntry::where('idempotency_key', $key)->first();
            if ($existing) {
                return $existing;
            }

            if ($this->balance($user, $currency) < $amountKobo) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Your wallet balance is too low for this order.',
                ]);
            }

            return WalletEntry::create([
                'user_id' => $user->id,
                'type' => 'purchase_debit',
                'amount' => -$amountKobo,
                'currency' => $currency,
                'order_id' => $order?->id,
                'description' => $description,
                'idempotency_key' => $key,
            ]);
        });
    }
}