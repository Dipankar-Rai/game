<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function send(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower((string) $request->string('email'))]);
        Password::sendResetLink($request->validate(['email' => ['required', 'string', 'email']]));

        // The same message either way, so this page does not reveal who has an account.
        return back()->with('status', 'If that email has an account, a reset link is on its way.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->string('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower((string) $request->string('email'))]);

        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

            // Log out every device, in case someone else had access.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            }
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Your password has been changed. Please log in.')
            : back()->withErrors(['email' => 'This reset link is invalid or has expired.']);
    }
}
