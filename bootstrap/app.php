<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: [
            'webhooks/payments',
        ]);

        $middleware->alias(['role' => EnsureUserHasRole::class]);

        // Language must be set before auth redirects build login URLs.
        $middleware->web(append: [SetLocale::class]);
        // Global, so it also covers redirects issued by auth before the web group's own middleware runs.
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: SetLocale::class);

        // Railway / reverse-proxy: trust X-Forwarded-* headers for HTTPS detection
        $middleware->trustProxies(
            at: env('TRUSTED_PROXIES', '*'),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();