<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Staff who logged in with a temporary password choose their own before they can use the admin panel. */
class RequireOwnPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        return $request->user()->must_change_password
            ? redirect()->route('admin.password.edit')
            : $next($request);
    }
}
