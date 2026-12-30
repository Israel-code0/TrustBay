<?php

namespace App\Support;

class Commission
{
    public static function percent(): float
    {
        return (float) config('marketplace.commission_percent', 8);
    }

    /** Commission in kobo for a given order amount, rounded to the nearest kobo. */
    public static function forKobo(int $grossKobo): int
    {
        $basisPoints = (int) round(self::percent() * 100);
        $fee = intdiv($grossKobo * $basisPoints + 5000, 10000);

        return max(0, min($fee, $grossKobo));
    }
}