<?php

namespace App\Support;

class Money
{
    public static function naira(int $kobo): string
    {
        $sign = $kobo < 0 ? '-' : '';

        return $sign . '₦' . number_format(abs($kobo) / 100, 2);
    }
}