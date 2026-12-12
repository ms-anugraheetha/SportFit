<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the app language from the {locale} URL segment (/en/..., /ar/...).
 * Routes without that segment (admin panel, webhooks) use the default language.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $segment = $request->route('locale');
        $supported = config('sportfit.locales');

        $locale = is_string($segment) && in_array($segment, $supported, true)
            ? $segment
            : config('sportfit.default_locale');

        app()->setLocale($locale);

        // route('products.index') then fills in {locale} automatically.
        URL::defaults(['locale' => $locale]);

        if ($segment !== null) {
            // Controllers should not receive {locale} as an argument.
            $request->route()->forgetParameter('locale');

            if ($request->hasSession()) {
                $request->session()->put('locale', $locale);
            }
        }

        return $next($request);
    }
}
