<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\LogOutDisabledAccounts;
use App\Http\Middleware\RequireSecondStep;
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

        // Changing or resetting a password logs out every other device.
        $middleware->authenticateSessions();

        // Language must be set before auth redirects build login URLs.
        $middleware->web(append: [SetLocale::class, LogOutDisabledAccounts::class, RequireSecondStep::class]);
        // Global, so it also covers redirects issued by auth before the web group's own middleware runs.
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: SetLocale::class);
        // Right after `auth`, before anything looks up what the address points to.
        $middleware->appendToPriorityList(after: AuthenticatesRequests::class, append: RequireSecondStep::class);

        // X-Forwarded-* headers (visitor IP, HTTPS) are believed only from the proxies named in TRUSTED_PROXIES.
        // Unset = nobody: on a server reached directly, a visitor could otherwise fake their IP and dodge the login
        // limit. Railway sets "*" (its edge replaces these headers). X-Forwarded-Host is never trusted.
        $middleware->trustProxies(
            at: env('TRUSTED_PROXIES') ?: null,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        \App\Support\ErrorPages::register($exceptions);
        \Sentry\Laravel\Integration::handles($exceptions);   // email alerts, see config/sentry.php
    })->create();