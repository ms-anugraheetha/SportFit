<?php

namespace App\Http\Middleware;

use App\Services\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff who only gave their password can see the shop, but nothing that needs a login: not the admin panel, and
 * not their own account page either (a stolen password could otherwise change the email address and password).
 * Covers every route behind `auth`, so a new one is protected without anyone remembering to.
 */
class RequireSecondStep
{
    public function __construct(private TwoFactorService $twoFactor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null
            || ! in_array('auth', $request->route()->gatherMiddleware(), true)
            || $request->routeIs('logout', 'admin.two-factor.show', 'admin.two-factor.enable', 'admin.two-factor.verify')
            || ! $this->twoFactor->required($user)
            || $this->twoFactor->passed($user)) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403, 'Please log in again.');

        return redirect()->guest(route('admin.two-factor.show'));   // and back to this page afterwards
    }
}
