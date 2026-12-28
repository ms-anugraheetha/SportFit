@props(['title' => null])
@php
    $isRtl = in_array(app()->getLocale(), config('sportfit.rtl_locales'), true);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0B0B0C">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('partials.favicons')
        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700,800&display=swap" rel="stylesheet" />
        @if ($isRtl)
            <link href="https://fonts.bunny.net/css?family=noto-sans-arabic:400,500,600,700&display=swap" rel="stylesheet" />
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-ink text-ink break-words">
        <div class="min-h-[100svh] flex flex-col lg:grid lg:grid-cols-2">

            {{-- Photo panel: a band behind the logo on phones, half the screen on desktop --}}
            <div class="relative isolate overflow-hidden bg-ink text-white h-60 shrink-0 lg:h-auto lg:min-h-[100svh]">
                <img src="{{ asset('images/promo/commercial-gym.webp') }}" alt="" width="1400" height="1400" fetchpriority="high"
                     class="absolute inset-0 -z-10 h-full w-full object-cover">
                <div class="absolute inset-0 -z-10 bg-ink/70 lg:bg-ink/30"></div>
                <div class="absolute inset-0 -z-10 hidden lg:block bg-gradient-to-t from-ink via-ink/50 to-ink/40"></div>

                <div class="flex h-full flex-col px-4 pt-[env(safe-area-inset-top)] pb-8 lg:p-12 xl:p-16">
                    <div class="flex justify-end pt-3 lg:hidden"><x-language-switch tone="dark" /></div>
                    <a href="{{ route('home') }}" class="m-auto lg:m-0 lg:self-start" aria-label="{{ config('app.name') }}">
                        <img src="{{ asset('images/sportfit-logo.svg') }}" alt="" width="1600" height="1030" class="h-28 w-auto lg:h-32">
                    </a>
                    <div class="mt-auto hidden max-w-lg lg:block">
                        <div class="h-1 w-14 bg-brand"></div>
                        <p class="heading-display mt-6 text-4xl leading-tight xl:text-5xl xl:leading-tight">{{ __('Premium fitness equipment') }}</p>
                        <p class="mt-4 text-lg text-gray-200">{{ \App\Models\Setting::quotesEnabled() ? __('Premium equipment for your home gym or your commercial facility.') : __('Premium equipment for your home gym.') }}</p>
                    </div>
                </div>
            </div>

            {{-- Form panel: a white sheet over the photo on phones --}}
            <div class="relative -mt-6 flex flex-1 flex-col rounded-t-3xl bg-white pb-safe lg:mt-0 lg:rounded-none">
                <div class="hidden justify-end px-12 pt-8 lg:flex"><x-language-switch /></div>
                <main class="mx-auto w-full max-w-md px-5 pb-10 pt-9 lg:my-auto lg:px-0 lg:py-12">
                    <x-form-expired class="mb-6" />
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
