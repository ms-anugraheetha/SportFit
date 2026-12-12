@props(['title' => null])
@php
    $isRtl = in_array(app()->getLocale(), config('sportfit.rtl_locales'), true);
    $cartCount = app(\App\Services\CartService::class)->count();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @if ($isRtl)
            <link href="https://fonts.bunny.net/css?family=noto-sans-arabic:400,500,600,700&display=swap" rel="stylesheet" />
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-white text-gray-900 min-h-screen flex flex-col">
        <header class="border-b bg-white" x-data="{ open: false }">
            <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="text-xl font-bold tracking-tight">{{ config('app.name') }}</a>

                <nav class="hidden md:flex items-center gap-6 text-sm">
                    <a href="{{ route('home') }}" class="hover:text-gray-600">{{ __('Home') }}</a>
                    <a href="{{ route('products.index') }}" class="hover:text-gray-600">{{ __('Products') }}</a>
                    <a href="{{ route('orders.track') }}" class="hover:text-gray-600">{{ __('Track order') }}</a>
                    <a href="{{ route('enquiries.create') }}" class="hover:text-gray-600">{{ __('Contact') }}</a>
                </nav>

                <div class="flex items-center gap-3 text-sm">
                    <x-language-switch />
                    <a href="{{ route('cart.index') }}" class="relative inline-flex items-center gap-1 border rounded px-3 py-1.5 hover:bg-gray-50">
                        {{ __('Cart') }}
                        @if ($cartCount > 0)
                            <span class="bg-gray-900 text-white text-xs rounded-full px-2 py-0.5" data-cart-count>{{ $cartCount }}</span>
                        @endif
                    </a>
                    @auth
                        @can('access-admin')
                            <a href="{{ route('admin.dashboard') }}" class="hidden sm:inline hover:text-gray-600">Admin</a>
                        @endcan
                        <a href="{{ route('orders.index') }}" class="hidden sm:inline hover:text-gray-600">{{ __('My orders') }}</a>
                        <a href="{{ route('profile.edit') }}" class="hidden sm:inline hover:text-gray-600">{{ Auth::user()->name }}</a>
                        <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                            @csrf
                            <button type="submit" class="hover:text-gray-600">{{ __('Log Out') }}</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="hover:text-gray-600">{{ __('Log in') }}</a>
                        <a href="{{ route('register') }}" class="hidden sm:inline bg-gray-900 text-white rounded px-3 py-1.5">{{ __('Register') }}</a>
                    @endauth
                    <button type="button" class="md:hidden" @click="open = !open" aria-label="{{ __('Menu') }}">☰</button>
                </div>
            </div>
            <div class="md:hidden border-t px-4 py-2 space-y-2 text-sm" x-show="open" x-cloak>
                <a href="{{ route('home') }}" class="block">{{ __('Home') }}</a>
                <a href="{{ route('products.index') }}" class="block">{{ __('Products') }}</a>
                <a href="{{ route('orders.track') }}" class="block">{{ __('Track order') }}</a>
                <a href="{{ route('enquiries.create') }}" class="block">{{ __('Contact') }}</a>
            </div>
        </header>

        <main class="flex-1">
            {{ $slot }}
        </main>

        <footer class="border-t bg-gray-50 mt-12">
            <div class="max-w-7xl mx-auto px-4 py-8 grid sm:grid-cols-3 gap-6 text-sm text-gray-600">
                <div>
                    <div class="font-semibold text-gray-900">{{ config('app.name') }}</div>
                    <p class="mt-1">{{ __('Premium fitness equipment') }}</p>
                </div>
                <div>
                    <div class="font-semibold text-gray-900">{{ __('Shop') }}</div>
                    <a href="{{ route('products.index') }}" class="block mt-1 hover:text-gray-900">{{ __('All products') }}</a>
                    <a href="{{ route('cart.index') }}" class="block hover:text-gray-900">{{ __('Cart') }}</a>
                </div>
                <div>
                    <div class="font-semibold text-gray-900">{{ __('Contact') }}</div>
                    <p class="mt-1">{{ __('Contact details coming soon.') }}</p>
                </div>
            </div>
            <div class="border-t py-3 text-center text-xs text-gray-500">&copy; {{ date('Y') }} {{ config('app.name') }}</div>
        </footer>
    </body>
</html>
