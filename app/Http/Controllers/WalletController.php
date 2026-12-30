<?php

namespace App\Http\Controllers;

use App\Services\WalletService;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function index(Request $request, WalletService $wallet)
    {
        $user = $request->user();

        return view('wallet.index', [
            'balance' => $wallet->balance($user),
            'entries' => $user->walletEntries()->with('order')->latest('id')->paginate(20),
        ]);
    }
}