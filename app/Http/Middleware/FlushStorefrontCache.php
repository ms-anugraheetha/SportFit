<?php

namespace App\Http\Middleware;

use App\Support\StorefrontCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** After any successful change in the admin panel, drop the cached storefront data so edits show at once. */
class FlushStorefrontCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe() && $response->getStatusCode() < 400) {
            StorefrontCache::flush();
        }

        return $response;
    }
}
