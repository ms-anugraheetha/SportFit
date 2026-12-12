@props(['title' => null, 'flash' => false])
@php
    $isRtl = in_array(app()->getLocale(), config('sportfit.rtl_locales'), true);
    $cartCount = app(\App\Services\CartService::class)->count();
    $shop = \App\Models\Setting::shop();
    $wishlistCount = auth()->check() ? app(\App\Services\WishlistService::class)->count(auth()->user()) : 0;
    $footerPages = \App\Models\Page::published()->whereIn('slug', array_keys(\App\Models\Page::SLUGS))->orderBy('id')->get();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700,800,900&display=swap" rel="stylesheet" />
        @if ($isRtl)
            <link href="https://fonts.bunny.net/css?family=noto-sans-arabic:400,500,600,700&display=swap" rel="stylesheet" />
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-white text-ink min-h-screen flex flex-col">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:text-ink focus:px-4 focus:py-2">{{ __('Skip to content') }}</a>
        <header class="bg-ink text-white sticky top-0 z-40" x-data="{ open: false, search: false }">
            <div class="max-w-7xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="text-2xl font-black tracking-tight leading-none" aria-label="{{ config('app.name') }}">
                    <span class="text-brand">SPORT</span><span class="text-white">FIT</span>
                </a>

                <nav class="hidden md:flex items-center gap-8 text-sm font-semibold">
                    <a href="{{ route('products.index') }}" class="hover:text-brand">{{ __('Shop') }}</a>
                    <a href="{{ route('orders.track') }}" class="hover:text-brand">{{ __('Track order') }}</a>
                    <a href="{{ route('enquiries.create', ['type' => 'quote']) }}" class="hover:text-brand">{{ __('Commercial') }}</a>
                    <a href="{{ route('enquiries.create') }}" class="hover:text-brand">{{ __('Contact') }}</a>
                </nav>

                <div class="flex items-center gap-3 text-sm">
                    <x-language-switch tone="dark" />
                    <button type="button" class="p-2 hover:text-brand" @click="search = !search" aria-label="{{ __('Search') }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    </button>
                    @auth
                        <a href="{{ route('orders.index') }}" class="p-2 hover:text-brand" aria-label="{{ __('My orders') }}" title="{{ Auth::user()->name }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="p-2 hover:text-brand" aria-label="{{ __('Log in') }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                        </a>
                    @endauth
                    <a href="{{ auth()->check() ? route('wishlist.index') : route('login') }}" class="relative p-2 hover:text-brand" aria-label="{{ __('My wishlist') }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
                        @if ($wishlistCount > 0)
                            <span class="absolute -top-0.5 -end-0.5 bg-brand text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center">{{ $wishlistCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('cart.index') }}" class="relative p-2 hover:text-brand" aria-label="{{ __('Cart') }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 4h2l2.4 11h10.2L20 7H6"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="17" cy="19.5" r="1.3"/></svg>
                        @if ($cartCount > 0)
                            <span class="absolute -top-0.5 -end-0.5 bg-brand text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center" data-cart-count>{{ $cartCount }}</span>
                        @endif
                    </a>
                    <button type="button" class="md:hidden p-2" @click="open = !open" aria-label="{{ __('Menu') }}">☰</button>
                </div>
            </div>

            <div class="border-t border-white/10" x-show="search" x-cloak>
                <form method="GET" action="{{ route('products.index') }}" class="max-w-7xl mx-auto px-4 py-3 flex gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ __('Search products') }}"
                           class="flex-1 rounded-md bg-white/10 border-white/20 text-white placeholder-gray-400 text-sm focus:border-brand focus:ring-brand">
                    <button class="btn-brand">{{ __('Search') }}</button>
                </form>
            </div>

            <div class="md:hidden border-t border-white/10 px-4 py-3 space-y-3 text-sm font-semibold" x-show="open" x-cloak>
                <a href="{{ route('products.index') }}" class="block">{{ __('Shop') }}</a>
                <a href="{{ route('orders.track') }}" class="block">{{ __('Track order') }}</a>
                <a href="{{ route('enquiries.create', ['type' => 'quote']) }}" class="block">{{ __('Commercial') }}</a>
                <a href="{{ route('enquiries.create') }}" class="block">{{ __('Contact') }}</a>
                @auth
                    <a href="{{ route('wishlist.index') }}" class="block">{{ __('My wishlist') }}</a>
                    <a href="{{ route('orders.index') }}" class="block">{{ __('My orders') }}</a>
                    @can('access-admin')
                        <a href="{{ route('admin.dashboard') }}" class="block">Admin</a>
                    @endcan
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('Log Out') }}</button></form>
                @else
                    <a href="{{ route('register') }}" class="block">{{ __('Register') }}</a>
                @endauth
            </div>
        </header>

        <main id="main" class="flex-1">
            @if ($flash && (session('success') || session('error')))
                <div class="max-w-7xl mx-auto px-4 mt-4">
                    @if (session('success'))<div class="bg-green-100 text-green-800 px-4 py-3 rounded" role="status">{{ session('success') }}</div>@endif
                    @if (session('error'))<div class="bg-red-100 text-red-800 px-4 py-3 rounded" role="alert">{{ session('error') }}</div>@endif
                </div>
            @endif
            {{ $slot }}
        </main>

        <footer class="bg-ink text-gray-300 mt-16">
            <div class="max-w-7xl mx-auto px-4 py-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
                <div>
                    <div class="text-2xl font-black tracking-tight"><span class="text-brand">SPORT</span><span class="text-white">FIT</span></div>
                    <p class="mt-3 text-gray-400 leading-relaxed">{{ __('Premium fitness equipment') }}</p>
                </div>
                <div>
                    <div class="font-bold text-white uppercase tracking-wide text-xs">{{ __('Shop') }}</div>
                    <a href="{{ route('products.index') }}" class="block mt-3 hover:text-white">{{ __('All products') }}</a>
                    <a href="{{ route('cart.index') }}" class="block mt-2 hover:text-white">{{ __('Cart') }}</a>
                </div>
                <div>
                    <div class="font-bold text-white uppercase tracking-wide text-xs">{{ __('Support') }}</div>
                    <a href="{{ route('orders.track') }}" class="block mt-3 hover:text-white">{{ __('Track order') }}</a>
                    <a href="{{ route('enquiries.create') }}" class="block mt-2 hover:text-white">{{ __('Contact') }}</a>
                    <a href="{{ route('enquiries.create', ['type' => 'quote']) }}" class="block mt-2 hover:text-white">{{ __('Get a quote') }}</a>
                    @foreach ($footerPages as $footerPage)
                        <a href="{{ route('pages.show', $footerPage->slug) }}" class="block mt-2 hover:text-white">{{ $footerPage->localized('title') }}</a>
                    @endforeach
                </div>
                <div>
                    <div class="font-bold text-white uppercase tracking-wide text-xs">{{ __('Contact') }}</div>
                    @if ($shop['phone'] || $shop['email'] || $shop['address'])
                        @if ($shop['address'])<p class="mt-3">{{ $shop['address'] }}</p>@endif
                        @if ($shop['phone'])<p class="mt-2" dir="ltr">{{ $shop['phone'] }}</p>@endif
                        @if ($shop['email'])<p class="mt-2">{{ $shop['email'] }}</p>@endif
                    @else
                        <p class="mt-3">{{ __('Contact details coming soon.') }}</p>
                    @endif
                    <p class="mt-4 text-xs text-gray-500">{{ __('Cash on delivery') }}</p>
                </div>
            </div>
            <div class="border-t border-white/10 py-4 text-center text-xs text-gray-500">&copy; {{ date('Y') }} {{ config('app.name') }}</div>
        </footer>
    </body>
</html>
