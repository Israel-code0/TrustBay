<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetTestMoney extends Command
{
    protected $signature = 'money:reset-test {--force : Skip the confirmation}';

    protected $description = 'TEST ONLY: delete all orders, payments, wallet entries and ledger records';

    public function handle(): int
    {
        // A safety lock: this can never run against live Paystack keys
        if (! str_starts_with((string) config('services.paystack.secret'), 'sk_test_')) {
            $this->error('Refusing to run: your Paystack key is not a test key.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('This deletes ALL orders, payments, wallet entries and ledger records. Users and listings stay. Continue?')) {
            return self::FAILURE;
        }

        DB::transaction(function () {
            // Put items back on sale for orders that were still holding stock
            Order::with('listing')->where('status', '!=', 'cancelled')->get()->each(function (Order $order) {
                $listing = $order->listing;

                if (! $listing) {
                    return;
                }

                $listing->quantity += $order->quantity;

                if ($listing->status === 'sold' && $listing->quantity > 0) {
                    $listing->status = 'active';
                }

                $listing->save();
            });

            DB::table('ledger_entries')->delete();
            DB::table('ledger_transactions')->delete();
            DB::table('wallet_entries')->delete();
            DB::table('payments')->delete();
            DB::table('orders')->delete();
        });

        $this->info('Done. Orders, payments, wallets and the ledger are empty.');

        return self::SUCCESS;
    }
}