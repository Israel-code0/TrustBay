<?php

namespace App\Console\Commands;

use App\Services\OrderSettlementService;
use Illuminate\Console\Command;

class AutoReleaseOrders extends Command
{
    protected $signature = 'orders:auto-release';

    protected $description = 'Release the money for shipped orders the buyer did not confirm in time';

    public function handle(OrderSettlementService $settlement): int
    {
        $count = $settlement->releaseDue();

        $this->info("Released {$count} order(s).");

        return self::SUCCESS;
    }
}