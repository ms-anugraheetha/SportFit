@props(['title' => null, 'description' => null, 'flash' => false, 'bottomNav' => true, 'sand' => false, 'image' => null, 'index' => true])
@php
    $isRtl = in_array(app()->getLocale(), config('sportfit.rtl_locales'), true);
    $cartCount = app(\App\Services\CartService::class)->count();
    $shop = \App\Models\Setting::shop();
    $quotesEnabled = \App\Models\Setting::quotesEnabled();
    $wishlistCount = auth()->check() ? app(\App\Services\WishlistService::class)->count(auth()->user()) : 0;
    $footerPages = \App\Models\Page::footerLinks();
    $description = \App\Support\Seo::text($description);
    $addresses = $index ? \App\Support\Seo::addresses(request()) : null;   // null on private and error pages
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
        @if ($description)<meta name="description" content="{{ $description }}">@endif
        @if ($addresses)
            <link rel="canonical" href="{{ $addresses[app()->getLocale()] }}">
            @foreach ($addresses as $language => $address)
                <link rel="alternate" hreflang="{{ $language }}" href="{{ $address }}">
            @endforeach
            <link rel="alternate" hreflang="x-default" href="{{ $addresses[config('sportfit.default_locale')] }}">
            {{-- Preview when the link is shared (WhatsApp, Instagram...) --}}
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="{{ config('app.name') }}">
            <meta property="og:title" content="{{ $title ?: config('app.name') }}">
            @if ($description)<meta property="og:description" content="{{ $description }}">@endif
            <meta property="og:url" content="{{ $addresses[app()->getLocale()] }}">
            <meta property="og:image" content="{{ $image ? url($image) : asset('images/share.jpg') }}">
            <meta property="og:locale" content="{{ $isRtl ? 'ar_KW' : 'en_US' }}">
            <meta name="twitter:card" content="summary_large_image">
        @endif
        {{ $head ?? '' }}
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700,800,900&display=swap" rel="stylesheet" />
        @if ($isRtl)
            <link href="https://fonts.bunny.net/css?family=noto-sans-arabic:400,500,600,700&display=swap" rel="stylesheet" />
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-white text-ink min-h-screen flex flex-col break-words">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-[60] focus:bg-white focus:text-ink focus:px-4 focus:py-2">{{ __('Skip to content') }}</a>

        <div x-data="{ menu: false, search: false,
                       closeMenu() { this.menu = false; this.$nextTick(() => this.$refs.menuBtn && this.$refs.menuBtn.focus()); } }"
             @keydown.escape.window="menu ? closeMenu() : (search = false)" @page-loading.window="menu = search = false"
             x-init="$watch('menu', open => {
                         document.body.classList.toggle('overflow-hidden', open);
                         ['site-header', 'page'].forEach(id => { const el = document.getElementById(id); if (el) el.toggleAttribute('inert', open); });
                         if (open) $nextTick(() => $refs.closeBtn && $refs.closeBtn.focus());
                     })">

            <header id="site-header" class="bg-ink text-white sticky top-0 z-40 pt-[env(safe-area-inset-top)]">
                <div class="container-page ps-2 pe-2 md:px-8 h-14 md:h-20 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1">
                        <button type="button" x-ref="menuBtn" class="touch-target md:hidden" @click="menu = true" :aria-expanded="menu" aria-controls="mobile-menu" aria-label="{{ __('Menu') }}">
                            <x-icon name="menu" class="w-6 h-6" />
                        </button>
                        <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ config('app.name') }}">
                            <img src="{{ asset('images/sportfit-logo.svg') }}" alt="" class="h-10 md:h-16 w-auto">
                        </a>
                    </div>


                        <nav class="hidden md:flex items-center {{ auth()->user()?->can('access-admin') ? 'gap-3 lg:gap-8' : 'gap-8' }} text-sm font-semibold" aria-label="{{ __('Main') }}">
                        <a href="{{ route('home') }}" class="hover:text-brand" @if (request()->routeIs('home')) aria-current="page" @endif>{{ __('Home') }}</a>
                        <a href="{{ route('products.index') }}" class="hover:text-brand">{{ __('Shop') }}</a>
                        <a href="{{ route('orders.track') }}" class="hover:text-brand">{{ __('Track order') }}</a>
                        @if ($quotesEnabled)<a href="{{ route('enquiries.create', ['type' => 'quote']) }}" class="hover:text-brand">{{ __('Commercial') }}</a>@endif
                        <a href="{{ route('enquiries.create') }}" class="hover:text-brand">{{ __('Contact') }}</a>
                    </nav>

                    <div class="flex items-center gap-1 md:gap-2 text-sm">
                        <span class="md:hidden"><x-language-switch tone="header" :compact="true" /></span>
                        {{-- Staff only. Phones have the same link in the menu. Icon alone below lg, where the header is tight. --}}
                        @can('access-admin')
                            <a href="{{ route('admin.dashboard') }}" class="hidden md:inline-flex touch-target lg:h-auto lg:py-1 lg:px-2 gap-1.5 lg:rounded lg:border border-white/20 text-gray-300 hover:text-white" aria-label="Admin" title="Admin">
                                <x-icon name="dashboard" /><span class="hidden lg:inline">Admin</span>
                            </a>
                        @endcan
                        <span class="hidden md:inline-flex"><x-language-switch tone="header" /></span>
                        <button type="button" class="touch-target hover:text-brand" @click="search = !search; $nextTick(() => search && $refs.q && $refs.q.focus())" :aria-expanded="search" aria-controls="site-search" aria-label="{{ __('Search') }}">
                            <x-icon name="search" />
                        </button>
                        <a href="{{ auth()->check() ? route('profile.edit') : route('login') }}" class="touch-target hover:text-brand hidden md:inline-flex" aria-label="{{ auth()->check() ? Auth::user()->name : __('Log in') }}">
                            <x-icon name="user" />
                        </a>
                        <a href="{{ auth()->check() ? route('wishlist.index') : route('login') }}" class="touch-target relative hover:text-brand hidden md:inline-flex" aria-label="{{ __('My wishlist') }}">
                            <x-icon name="heart" />
                            <span class="absolute top-0.5 end-0.5 bg-brand text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center {{ $wishlistCount > 0 ? '' : 'hidden' }}" data-wishlist-count>{{ $wishlistCount }}</span>
                        </a>
                        <a href="{{ route('cart.index') }}" class="touch-target relative hover:text-brand" aria-label="{{ __('Cart') }}">
                            <x-icon name="cart" />
                            <span class="absolute top-0.5 end-0.5 bg-brand text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center {{ $cartCount > 0 ? '' : 'hidden' }}" data-cart-count>{{ $cartCount }}</span>
                        </a>
                    </div>
                </div>

                <div id="site-search" class="border-t border-white/10" x-show="search" x-cloak>
                    <form method="GET" action="{{ route('products.index') }}" role="search" class="container-page py-3 flex gap-2">
                        <input type="search" name="search" x-ref="q" value="{{ request('search') }}" placeholder="{{ __('Search products') }}" maxlength="100" enterkeyhint="search"
                               class="flex-1 min-w-0 rounded-md bg-white/10 border-white/20 text-white placeholder-gray-400 focus:border-brand focus:ring-brand">
                        <button class="btn-brand">{{ __('Search') }}</button>
                    </form>
                </div>
            </header>

            {{-- Mobile menu: slides in from the start edge (left in English, right in Arabic) --}}
            <div id="mobile-menu" class="fixed inset-0 z-50 md:hidden" :class="menu ? '' : 'pointer-events-none'" :inert="! menu" role="dialog" aria-modal="true" aria-label="{{ __('Menu') }}">
                <div class="absolute inset-0 bg-black/60" x-show="menu" x-cloak @click="closeMenu()"
                     x-transition:enter="transition-opacity duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>
                <div class="absolute inset-y-0 start-0 w-[85%] max-w-sm bg-ink text-white flex flex-col overflow-y-auto overscroll-contain pt-[env(safe-area-inset-top)] pb-safe" x-show="menu" x-cloak
                     x-transition:enter="transition-transform duration-200 ease-out" x-transition:enter-start="-translate-x-full rtl:translate-x-full" x-transition:enter-end="translate-x-0"
                     x-transition:leave="transition-transform duration-150 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full rtl:translate-x-full">
                    <div class="flex items-center justify-between ps-4 pe-2 h-14 border-b border-white/10 shrink-0">
                        <span class="text-xl font-black tracking-tight"><span class="text-brand">SPORT</span>FIT</span>
                        <button type="button" x-ref="closeBtn" class="touch-target" @click="closeMenu()" aria-label="{{ __('Close menu') }}"><x-icon name="close" class="w-6 h-6" /></button>
                    </div>
                    <nav class="flex-1 py-2 text-base font-semibold" aria-label="{{ __('Menu') }}">
                        @php $row = 'flex items-center min-h-[3rem] px-4 hover:bg-white/10'; @endphp
                        <a href="{{ route('home') }}" class="{{ $row }}" @if (request()->routeIs('home')) aria-current="page" @endif>{{ __('Home') }}</a>
                        <a href="{{ route('products.index') }}" class="{{ $row }}">{{ __('Shop') }}</a>
                        <a href="{{ route('orders.track') }}" class="{{ $row }}">{{ __('Track order') }}</a>
                        @if ($quotesEnabled)<a href="{{ route('enquiries.create', ['type' => 'quote']) }}" class="{{ $row }}">{{ __('Commercial') }}</a>@endif
                        <a href="{{ route('enquiries.create') }}" class="{{ $row }}">{{ __('Contact') }}</a>
                        @foreach ($footerPages as $footerPage)
                            <a href="{{ route('pages.show', $footerPage->slug) }}" class="{{ $row }} text-sm font-medium text-gray-300">{{ $footerPage->localized('title') }}</a>
                        @endforeach
                        <div class="my-2 border-t border-white/10"></div>
                        @auth
                            <a href="{{ route('orders.index') }}" class="{{ $row }}">{{ __('My orders') }}</a>
                            <a href="{{ route('wishlist.index') }}" class="{{ $row }}">{{ __('My wishlist') }}</a>
                            <a href="{{ route('profile.edit') }}" class="{{ $row }}">{{ Auth::user()->name }}</a>
                            @can('access-admin')<a href="{{ route('admin.dashboard') }}" class="{{ $row }}">Admin</a>@endcan
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="{{ $row }} w-full text-start">{{ __('Log Out') }}</button></form>
                        @else
                            <a href="{{ route('login') }}" class="{{ $row }}">{{ __('Log in') }}</a>
                            <a href="{{ route('register') }}" class="{{ $row }}">{{ __('Register') }}</a>
                        @endauth
                    </nav>
                    <div class="p-4 border-t border-white/10"><x-language-switch tone="dark" /></div>
                </div>
            </div>
        </div>

        <div id="page" class="flex-1 flex flex-col {{ $bottomNav ? 'pb-[calc(3.5rem+env(safe-area-inset-bottom))] md:pb-0' : '' }}">
        <main id="main" class="flex-1 {{ $sand ? 'bg-sand' : '' }}">
            {{-- Success messages slide up as a small toast; errors stay on the page. --}}
            @if ($flash && session('success'))
                <x-toast :message="session('success')" />
            @endif
            @if ($flash && session('error'))
                <div class="container-page mt-4">
                    @if (session('error'))<div class="bg-red-100 text-red-800 px-4 py-3 rounded" role="alert">{{ session('error') }}</div>@endif
                </div>
            @endif
            <x-form-expired class="container-page mt-4" />
            {{ $slot }}
            {{-- Messages from background actions such as Add to cart (see cartAdd in resources/js/app.js). --}}
            <x-toast :listen="true" :bottom="$bottomNav ? null : 'bottom-[calc(6rem+env(safe-area-inset-bottom))] md:bottom-8'" />
        </main>

        <footer class="bg-ink text-gray-300 {{ $sand ? '' : 'mt-12 md:mt-16' }}">
            <div class="container-page py-10 md:py-12 grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-8 text-sm">
                <div class="col-span-2 lg:col-span-1">
                    <img src="{{ asset('images/sportfit-logo.svg') }}" alt="{{ config('app.name') }}" class="h-14 md:h-16 w-auto -ms-1">
                    <p class="mt-3 text-gray-400 leading-relaxed">{{ __('Premium fitness equipment') }}</p>
                </div>
                <div>
                    <div class="font-bold text-white uppercase tracking-wide text-xs">{{ __('Shop') }}</div>
                    <a href="{{ route('products.index') }}" class="block mt-2 py-1 hover:text-white">{{ __('All products') }}</a>
                    <a href="{{ route('cart.index') }}" class="block py-1 hover:text-white">{{ __('Cart') }}</a>
                </div>
                <div>
                    <div class="font-bold text-white uppercase tracking-wide text-xs">{{ __('Support') }}</div>
                    <a href="{{ route('orders.track') }}" class="block mt-2 py-1 hover:text-white">{{ __('Track order') }}</a>
                    <a href="{{ route('enquiries.create') }}" class="block py-1 hover:text-white">{{ __('Contact') }}</a>
                    @if ($quotesEnabled)<a href="{{ route('enquiries.create', ['type' => 'quote']) }}" class="block py-1 hover:text-white">{{ __('Get a quote') }}</a>@endif
                    @foreach ($footerPages as $footerPage)
                        <a href="{{ route('pages.show', $footerPage->slug) }}" class="block py-1 hover:text-white">{{ $footerPage->localized('title') }}</a>
                    @endforeach
                </div>
                <div class="col-span-2 lg:col-span-1">
                    <div class="font-bold text-white uppercase tracking-wide text-xs">{{ __('Contact') }}</div>
                    @if ($shop['phone'] || $shop['email'] || $shop['address'])
                        @if ($shop['address'])<p class="mt-3">{{ $shop['address'] }}</p>@endif
                        @if ($shop['phone'])<p class="mt-2"><bdi dir="ltr">{{ $shop['phone'] }}</bdi></p>@endif
                        @if ($shop['email'])<p class="mt-2">{{ $shop['email'] }}</p>@endif
                    @else
                        <p class="mt-3">{{ __('Contact details coming soon.') }}</p>
                    @endif
                    @if (\App\Models\Setting::cashOnDeliveryEnabled())<p class="mt-4 text-xs text-gray-500">{{ __('Cash on delivery') }}</p>@endif
                </div>
            </div>
            <div class="border-t border-white/10 py-4 text-center text-xs text-gray-500">&copy; {{ date('Y') }} {{ config('app.name') }}</div>
        </footer>

        {{-- Support button on every shop page except checkout. On phones it sits above the tab bar, the cart total or the purchase bar. --}}
        @unless (request()->routeIs('checkout.*'))
            @php
                $supportBottom = match (true) {
                    ! $bottomNav => 'bottom-[calc(6rem+env(safe-area-inset-bottom))]',
                    request()->routeIs('cart.*') => 'bottom-[calc(9.75rem+env(safe-area-inset-bottom))]',
                    default => 'bottom-[calc(4.5rem+env(safe-area-inset-bottom))]',
                };
            @endphp
            <x-support-button :bottom="$supportBottom.' md:bottom-8'" />
        @endunless
        </div>

        @if ($bottomNav)
            {{-- Phone tab bar: the five places people go most. Sits above the home bar. --}}
            @php
                $tab = fn ($on) => 'flex flex-1 flex-col items-center justify-center gap-0.5 min-h-[3.5rem] text-[11px] font-semibold '.($on ? 'text-brand' : 'text-gray-300');
            @endphp
            <nav data-tab-bar class="fixed bottom-0 inset-x-0 z-40 md:hidden bg-ink text-white border-t border-white/10 pb-safe flex" aria-label="{{ __('Quick links') }}">
                <a href="{{ route('home') }}" class="{{ $tab(request()->routeIs('home')) }}" @if (request()->routeIs('home')) aria-current="page" @endif><x-icon name="home" class="w-6 h-6" />{{ __('Home') }}</a>
                <a href="{{ route('products.index') }}" class="{{ $tab(request()->routeIs('products.*')) }}" @if (request()->routeIs('products.*')) aria-current="page" @endif><x-icon name="shop" class="w-6 h-6" />{{ __('Shop') }}</a>
                <a href="{{ auth()->check() ? route('wishlist.index') : route('login') }}" class="{{ $tab(request()->routeIs('wishlist.*')) }} relative" @if (request()->routeIs('wishlist.*')) aria-current="page" @endif>
                    <x-icon name="heart" class="w-6 h-6" />{{ __('Wishlist') }}
                    <span class="absolute top-1.5 start-1/2 ms-2 bg-brand text-white text-[10px] font-bold rounded-full min-w-[16px] h-4 px-1 flex items-center justify-center {{ $wishlistCount > 0 ? '' : 'hidden' }}" data-wishlist-count>{{ $wishlistCount }}</span>
                </a>
                <a href="{{ route('cart.index') }}" class="{{ $tab(request()->routeIs('cart.*')) }} relative" @if (request()->routeIs('cart.*')) aria-current="page" @endif>
                    <x-icon name="cart" class="w-6 h-6" />{{ __('Cart') }}
                    <span class="absolute top-1.5 start-1/2 ms-2 bg-brand text-white text-[10px] font-bold rounded-full min-w-[16px] h-4 px-1 flex items-center justify-center {{ $cartCount > 0 ? '' : 'hidden' }}" data-cart-count>{{ $cartCount }}</span>
                </a>
                <a href="{{ auth()->check() ? route('profile.edit') : route('login') }}" class="{{ $tab(request()->routeIs('profile.*', 'login', 'register', 'orders.index')) }}" @if (request()->routeIs('profile.*', 'login', 'register', 'orders.index')) aria-current="page" @endif><x-icon name="user" class="w-6 h-6" />{{ __('Account') }}</a>
            </nav>
        @endif
        @include('partials.page-skeletons')
    </body>
</html>
