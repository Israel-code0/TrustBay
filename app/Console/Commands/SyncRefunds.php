<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\OrderPaymentService;
use Illuminate\Console\Command;

class SyncRefunds extends Command
{
    protected $signature = 'refunds:sync';

    protected $description = 'Ask Paystack for the latest status of refunds that are still in progress';

    public function handle(OrderPaymentService $payments): int
    {
        $rows = Payment::whereIn('refund_status', ['pending', 'processing'])
            ->whereNotNull('refund_reference')
            ->get();

        $rows->each(fn (Payment $payment) => $payments->syncRefund($payment));

        $this->info("Checked {$rows->count()} refund(s).");

        return self::SUCCESS;
    }
}