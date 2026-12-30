<?php

namespace App\Http\Controllers;

use App\Models\LedgerEntry;
use App\Models\Order;
use App\Models\User;
use App\Models\WalletEntry;
use App\Services\LedgerService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EarningsController extends Controller
{
    public function index(Request $request, LedgerService $ledger)
    {
        $user = $request->user();

        $available = $ledger->balance(LedgerService::SELLER, $user->id);

        $held = Order::with(['payments', 'buyer'])
            ->where('seller_id', $user->id)
            ->whereNotNull('paid_at')
            ->whereIn('status', ['pending', 'confirmed', 'shipped'])
            ->latest()
            ->get();

        $onHold = (int) $held->sum(fn (Order $order) => $order->estimated_earning_kobo);

        $released = Order::where('seller_id', $user->id)->whereNotNull('released_at');
        $lifetime = (int) (clone $released)->sum('seller_earning_kobo');
        $fees = (int) (clone $released)->sum('commission_kobo');

        $entries = LedgerEntry::with('transaction.order')
            ->where('account', LedgerService::SELLER)
            ->where('user_id', $user->id)
            ->latest('id')
            ->paginate(20);

        return view('earnings.index', [
            'available' => $available,
            'onHold' => $onHold,
            'lifetime' => $lifetime,
            'fees' => $fees,
            'held' => $held,
            'entries' => $entries,
        ]);
    }

    public function toWallet(Request $request, LedgerService $ledger, WalletService $wallet)
    {
        $user = $request->user();

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'request_id' => ['required', 'uuid'],
        ]);

        $kobo = (int) round(((float) $data['amount']) * 100);

        // The same form can only ever be applied once, even if the button is pressed twice
        $key = 'earnings_to_wallet:' . $user->id . ':' . $data['request_id'];

        $result = DB::transaction(function () use ($user, $kobo, $key, $ledger, $wallet) {
            // One change to this person's money at a time
            User::whereKey($user->id)->lockForUpdate()->first();

            if (WalletEntry::where('idempotency_key', $key)->exists()) {
                return 'duplicate';
            }

            if ($ledger->balance(LedgerService::SELLER, $user->id) < $kobo) {
                return 'low';
            }

            $ledger->post($key, 'earnings_to_wallet', [
                ['account' => LedgerService::SELLER, 'user_id' => $user->id, 'amount' => -$kobo],
                ['account' => LedgerService::WALLETS, 'amount' => $kobo],
            ], 'Earnings moved to wallet by ' . $user->display_name);

            $wallet->credit($user, $kobo, 'earnings_transfer', $key, 'Moved from your earnings');

            return 'ok';
        });

        if ($result === 'low') {
            return back()->withErrors(['amount' => 'That is more than your available earnings.'])->withInput();
        }

        if ($result === 'duplicate') {
            return redirect()->route('wallet.index')->with('status', 'That transfer was already done.');
        }

        return redirect()->route('wallet.index')
            ->with('status', $wallet->format($kobo) . ' was moved from your earnings to your wallet.');
    }
}