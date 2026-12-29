<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\LoginLimits;
use App\Support\PasswordRules;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRules::customer()],
        ], PasswordRules::messages());

        // Staff need a longer password. Checked only for a genuine link, so the error never reveals a staff account.
        $account = Password::getUser($request->only('email'));
        $broker = Password::broker($account?->passwordBroker());
        if ($account instanceof User && $broker->tokenExists($account, $request->token)) {
            $request->validate(['password' => [PasswordRules::for($account)]], PasswordRules::messages());
        }

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = $broker->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                    'must_change_password' => false,
                ])->save();

                LoginLimits::clearAccount($user->email);
                event(new PasswordReset($user));
            }
        );

        // One message for every failure (wrong email, used or expired link), so it never reveals who has an account.
        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __('Your password has been changed. Please log in.'))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __('This reset link is not valid or has expired. Please ask for a new one.')]);
    }
}
