<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function __invoke(Request $request, WalletService $wallets): RedirectResponse
    {
        $age = config('game.minimum_age');
        $latestBirthday = now(config('game.timezone'))->subYears($age)->toDateString();

        $request->merge(['email' => strtolower((string) $request->string('email'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', "before_or_equal:{$latestBirthday}"],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ], [
            'date_of_birth.before_or_equal' => "You must be at least {$age} years old to join.",
            'terms.accepted' => 'Please confirm that you understand coins have no cash value.',
        ]);

        // The account and its wallet are created together, or not at all.
        $user = DB::transaction(function () use ($data, $wallets) {
            $user = User::create($data);
            $wallets->open($user);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')
            ->with('status', 'Welcome! '.number_format(config('game.welcome_coins')).' free coins are in your wallet.');
    }
}
