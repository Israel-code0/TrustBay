<?php

namespace App\Support;

use Carbon\CarbonInterface;

class ReadyWindow
{
    /**
     * "from 12th to 18th of January", "from 28th of January to 3rd of February",
     * or "on 12th of January" when both dates are the same day.
     */
    public static function format(CarbonInterface $from, CarbonInterface $to): string
    {
        $showYear = $from->year !== $to->year || $to->year !== now()->year;
        $year = $showYear ? ' Y' : '';

        if ($from->isSameDay($to)) {
            return 'on ' . $from->format('jS \o\f F' . $year);
        }

        if ($from->format('Y-m') === $to->format('Y-m')) {
            return 'from ' . $from->format('jS') . ' to ' . $to->format('jS \o\f F' . $year);
        }

        return 'from ' . $from->format('jS \o\f F' . ($from->year !== $to->year ? ' Y' : ''))
            . ' to ' . $to->format('jS \o\f F' . $year);
    }
}