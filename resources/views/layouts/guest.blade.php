<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(app()->getLocale(), config('sportfit.rtl_locales'), true) ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('partials.favicons')

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700&display=swap" rel="stylesheet" />
        @if (in_array(app()->getLocale(), config('sportfit.rtl_locales'), true))
            <link href="https://fonts.bunny.net/css?family=noto-sans-arabic:400,500,600&display=swap" rel="stylesheet" />
        @endif

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased break-words">
        <div class="min-h-[100svh] flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div class="w-full sm:max-w-md px-6 flex justify-end">
                <x-language-switch />
            </div>

            <div>
                <a href="{{ route('home') }}">
                    <img src="{{ asset('images/sportfit-logo.svg') }}" alt="{{ config('app.name') }}" class="w-40 bg-ink rounded-lg p-3">
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-4 sm:px-6 py-5 bg-white shadow-md overflow-hidden sm:rounded-lg mb-[env(safe-area-inset-bottom)]">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
