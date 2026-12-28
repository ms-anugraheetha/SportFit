@props(['title', 'message', 'home' => true])
{{--
    A complete page on its own: no database, session, cart or built CSS, because any of those may be what broke.
    Keep it that way: only plain styles, translations and files from public/.
--}}
@php
    $isRtl = in_array(app()->getLocale(), config('sportfit.rtl_locales'), true);
    $inAdmin = request()->is('admin', 'admin/*');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0B0B0C">
        @include('partials.favicons')
        <title>{{ $title }} · {{ config('app.name') }}</title>
        <link href="https://fonts.bunny.net/css?family={{ $isRtl ? 'noto-sans-arabic:400,700' : 'montserrat:400,700,800' }}&display=swap" rel="stylesheet">
        <style>
            * { box-sizing: border-box; margin: 0; }
            body { min-height: 100vh; min-height: 100svh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2rem 1.25rem; text-align: center; background: #0B0B0C; color: #fff; font-family: Montserrat, ui-sans-serif, system-ui, sans-serif; line-height: 1.6; }
            [dir="rtl"] body { font-family: "Noto Sans Arabic", ui-sans-serif, system-ui, sans-serif; }
            img { width: 11rem; max-width: 60%; height: auto; }
            h1 { margin-top: 2.5rem; font-size: 1.75rem; font-weight: 800; line-height: 1.2; text-transform: uppercase; }
            p { margin-top: 1rem; max-width: 28rem; color: #D1D5DB; }
            a { display: inline-flex; align-items: center; min-height: 2.75rem; margin-top: 2rem; padding: .625rem 1.5rem; border-radius: .375rem; background: #E31E3F; color: #fff; font-size: .875rem; font-weight: 700; text-decoration: none; }
            a:hover { background: #C0152F; }
            a:focus-visible { outline: 2px solid #fff; outline-offset: 3px; }
        </style>
    </head>
    <body>
        <img src="{{ asset('images/sportfit-logo.svg') }}" alt="{{ config('app.name') }}" width="1600" height="1030">
        <main>
            <h1>{{ $title }}</h1>
            <p>{{ $message }}</p>
            @if ($home)
                <a href="{{ $inAdmin ? url('/admin') : url('/'.app()->getLocale()) }}">{{ $inAdmin ? 'Back to the dashboard' : __('Back to home') }}</a>
            @endif
        </main>
    </body>
</html>
