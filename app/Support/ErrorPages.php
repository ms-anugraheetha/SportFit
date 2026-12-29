<?php

namespace App\Support;

use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * What a visitor sees when something goes wrong. The pages themselves are in resources/views/errors.
 *
 * Laravel picks the page; this only sets the language first, because many errors happen before
 * SetLocale has run, and sends an expired form back to where it was filled in.
 */
class ErrorPages
{
    /** Never put back into a form. */
    private const SECRET_FIELDS = ['_token', '_method', 'password', 'password_confirmation', 'current_password', 'code'];

    public static function register(Exceptions $exceptions): void
    {
        $exceptions->render(function (Throwable $e, Request $request) {
            self::useAddressLanguage($request);

            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 419 && ! $request->expectsJson() && $request->hasSession()) {
                return self::backToForm($request);
            }

            return null;   // Laravel carries on and shows the page for this error
        });
    }

    /** /ar/... is Arabic, anything else (admin included) is English. */
    private static function useAddressLanguage(Request $request): void
    {
        $segment = $request->segment(1);
        $locale = in_array($segment, config('sportfit.locales'), true) ? $segment : config('sportfit.default_locale');

        app()->setLocale($locale);
        URL::defaults(['locale' => $locale]);
    }

    private static function backToForm(Request $request): RedirectResponse
    {
        $previous = (string) $request->headers->get('referer');

        // Only back to our own pages: another site can post to a form here too.
        if (! str_starts_with($previous, url('/').'/')) {
            return redirect()->to($request->is('admin', 'admin/*') ? route('admin.dashboard') : route('home'));
        }

        return redirect()->to($previous)
            ->withInput(collect($request->input())->except(self::SECRET_FIELDS)->all())
            ->with('form_expired', true);
    }
}
