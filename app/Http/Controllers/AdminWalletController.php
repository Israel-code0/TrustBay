<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WalletEntry;
use App\Services\LedgerService;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminWalletController extends Controller
{
    public function index()
    {
        return view('admin.credits', [
            'credits' => WalletEntry::with(['user', 'creator'])
                ->where('type', 'promo_credit')
                ->latest('id')
                ->paginate(20),
            'totalGiven' => (int) WalletEntry::where('type', 'promo_credit')->sum('amount'),
            'max' => (int) config('marketplace.max_admin_credit'),
        ]);
    }

    public function store(Request $request, WalletService $wallet, LedgerService $ledger)
    {
        $max = (int) config('marketplace.max_admin_credit');

        $data = $request->validate([
            'email' => ['required', 'email'],
            'amount' => ['required', 'numeric', 'min:1', 'max:' . $max],
            'reason' => ['required', 'string', 'min:5', 'max:300'],
            'request_id' => ['required', 'uuid'],
        ]);

        $admin = $request->user();
        $target = User::where('email', $data['email'])->first();

        if (! $target) {
            return back()->withErrors(['email' => 'No user has that email address.'])->withInput();
        }

        if ($target->id === $admin->id) {
            return back()->withErrors(['email' => "You can't credit your own wallet."])->withInput();
        }

        if ($target->suspended_at) {
            return back()->withErrors(['email' => 'This account is suspended.'])->withInput();
        }

        $kobo = (int) round(((float) $data['amount']) * 100);
        $reason = trim($data['reason']);

        // The same form can only ever be applied once, even if the button is pressed twice
        $key = 'admin_credit:' . $data['request_id'];

        DB::transaction(function () use ($target, $admin, $kobo, $reason, $key, $wallet, $ledger) {
            User::whereKey($target->id)->lockForUpdate()->first();

            if (WalletEntry::where('idempotency_key', $key)->exists()) {
                return;
            }

            $ledger->post($key, 'promo_credit', [
                ['account' => LedgerService::PROMOTIONS, 'amount' => -$kobo],
                ['account' => LedgerService::WALLETS, 'amount' => $kobo],
            ], 'Admin credit to ' . $target->display_name . ': ' . $reason);

            $wallet->credit(
                $target,
                $kobo,
                'promo_credit',
                $key,
                'Credit from ' . config('app.name') . ': ' . Str::limit($reason, 120),
                null,
                'NGN',
                $admin->id,
                $reason
            );
        });

        Log::info('Admin credited a wallet', [
            'admin_id' => $admin->id,
            'user_id' => $target->id,
            'amount_kobo' => $kobo,
        ]);

        return redirect()->route('admin.credits.index')
            ->with('status', $wallet->format($kobo) . ' was added to ' . $target->display_name . "'s wallet.");
    }
}