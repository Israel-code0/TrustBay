<?php

namespace App\Http\Controllers;

use App\Models\LedgerEntry;
use App\Models\Order;
use App\Services\LedgerService;
use Illuminate\Http\Request;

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
}