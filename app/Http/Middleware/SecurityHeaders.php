<?php

namespace App\Http\Middleware;

use App\Support\ContentSecurityPolicy;
use App\Support\Seo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Baseline browser protections for every response. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if (ContentSecurityPolicy::applies($response)) {
            $response->headers->set('Content-Security-Policy', ContentSecurityPolicy::header());
        }

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Staging and other non-public copies must never appear in search results.
        if (! config('sportfit.search_indexing')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif (! Seo::isPublic($request) && ! $response->isRedirection()) {
            // Cart, checkout, account, orders, admin and search results. A redirect says nothing itself.
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        // Private order pages and the account area must never be stored by shared caches.
        if ($request->is('*/order/*', '*/account/*', '*/profile', 'admin', 'admin/*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
