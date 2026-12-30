<?php

namespace App\Console\Commands;

use App\Services\OrderPaymentService;
use Illuminate\Console\Command;

class ExpireUnpaidOrders extends Command
{
    protected $signature = 'orders:expire-unpaid';

    protected $description = 'Cancel orders that were not paid in time and put the items back on sale';

    public function handle(OrderPaymentService $payments): int
    {
        $count = $payments->expireAllDue();

        $this->info("Checked {$count} unpaid order(s).");

        return self::SUCCESS;
    }
}