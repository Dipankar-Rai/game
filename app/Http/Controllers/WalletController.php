<?php

namespace App\Http\Controllers;

use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function show(Request $request, WalletService $wallets): View
    {
        $wallet = $request->user()->wallet;

        return view('wallet', [
            'wallet' => $wallet,
            'claimed' => $wallets->dailyClaimed($request->user()),
            'entries' => $wallet->entries()->with('transaction')->latest('id')->simplePaginate(20),
        ]);
    }

    public function claimDaily(Request $request, WalletService $wallets): RedirectResponse
    {
        $message = $wallets->claimDaily($request->user())
            ? number_format(config('game.daily_coins')).' free coins added.'
            : 'You have already claimed today\'s coins. Come back tomorrow.';

        return redirect()->route('wallet')->with('status', $message);
    }
}
