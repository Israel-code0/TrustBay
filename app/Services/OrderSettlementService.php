<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Commission;
use Illuminate\Support\Facades\DB;

class OrderSettlementService
{
    public function __construct(private LedgerService $ledger)
    {
    }

    /**
     * Mark a shipped order as completed and release the money to the seller.
     * $by is 'buyer' or 'auto'. Returns false if the order was not in a state to complete.
     */
    public function complete(Order $order, string $by): bool
    {
        return DB::transaction(function () use ($order, $by) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'shipped') {
                return false;
            }

            $gross = $locked->paid_kobo;

            $updates = [
                'status' => 'completed',
                'completed_at' => now(),
                'completion_type' => $by,
            ];

            // Orders from before payments existed have nothing held, so only the status changes
            if ($gross > 0) {
                $fee = Commission::forKobo($gross);

                $this->ledger->release($locked, $gross, $fee);

                $updates += [
                    'released_at' => now(),
                    'commission_kobo' => $fee,
                    'seller_earning_kobo' => $gross - $fee,
                ];
            }

            $locked->update($updates);

            return true;
        });
    }

    /** Releases every shipped order whose waiting time is over. */
    public function releaseDue(): int
    {
        $days = (int) config('marketplace.auto_release_days');

        if ($days < 1) {
            return 0;
        }

        $released = 0;

        Order::where('status', 'shipped')
            ->where('shipped_at', '<=', now()->subDays($days))
            ->get()
            ->each(function (Order $order) use (&$released) {
                if ($this->complete($order, 'auto')) {
                    $released++;
                }
            });

        return $released;
    }
}