@props(['title' => 'Admin', 'subtitle' => null])
<!DOCTYPE html>
<html lang="en" dir="ltr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('partials.favicons')
        <title>{{ $title }} · {{ config('app.name') }} Admin</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700,800&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-sand/40 text-ink">
        <a href="#admin-main" class="sr-only focus:not-sr-only focus:fixed focus:z-[60] focus:bg-white focus:text-ink focus:px-4 focus:py-2 focus:m-2 focus:rounded">Skip to content</a>
        <div class="min-h-screen md:flex"
             x-data="{ nav: false, desktop: window.matchMedia('(min-width: 768px)').matches,
                       init() { window.matchMedia('(min-width: 768px)').addEventListener('change', e => { this.desktop = e.matches; if (e.matches) this.nav = false; });
                                this.$watch('nav', on => document.body.classList.toggle('overflow-hidden', on && ! this.desktop)); } }"
             @keydown.escape.window="nav = false">
            {{-- Phone top bar: opens the menu drawer --}}
            <div class="md:hidden sticky top-0 z-30 flex items-center gap-2 bg-ink text-white h-14 ps-2 pe-4 pt-[env(safe-area-inset-top)] box-content">
                <button type="button" class="touch-target" @click="nav = true" :aria-expanded="nav" aria-controls="admin-nav" aria-label="Open menu"><x-icon name="menu" class="w-5 h-5" /></button>
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2"><img src="{{ asset('images/sportfit-logo.svg') }}" alt="SportFit" class="h-11 w-auto"><span class="text-xs font-medium text-gray-400">Admin</span></a>
            </div>
            <div class="fixed inset-0 z-40 bg-black/50 md:hidden" x-show="nav" x-cloak @click="nav = false"></div>

            <aside id="admin-nav" class="fixed inset-y-0 start-0 z-50 w-64 flex flex-col overflow-y-auto overscroll-contain transition-transform -translate-x-full rtl:translate-x-full md:translate-x-0 md:rtl:translate-x-0 md:sticky md:top-0 md:h-screen md:z-auto md:w-60 bg-ink text-gray-300 shrink-0 pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)] md:p-0"
                   :class="nav && 'translate-x-0 rtl:translate-x-0'" :inert="! nav && ! desktop" aria-label="Admin menu">
                <div class="h-14 md:h-16 px-4 flex items-center justify-between border-b border-white/10 shrink-0">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 text-white"><img src="{{ asset('images/sportfit-logo.svg') }}" alt="SportFit" class="h-11 md:h-14 w-auto"><span class="text-[11px] font-medium uppercase tracking-widest text-gray-500">Admin</span></a>
                    <button type="button" class="touch-target md:hidden -me-3" @click="nav = false" aria-label="Close menu"><x-icon name="close" class="w-5 h-5" /></button>
                </div>

                @php
                    $link = fn ($active) => 'group flex items-center gap-3 min-h-[2.75rem] md:min-h-[2.25rem] rounded-md ps-3 pe-3 text-sm font-medium transition '.($active ? 'bg-white/10 text-white' : 'text-gray-400 hover:bg-white/5 hover:text-white');
                    $group = 'px-3 pt-5 pb-1 text-[11px] font-semibold uppercase tracking-widest text-gray-500';
                    $item = function ($route, $pattern, $icon, $label) use ($link) {
                        $active = request()->routeIs($pattern);
                        return ['href' => route($route), 'class' => $link($active), 'active' => $active, 'icon' => $icon, 'label' => $label];
                    };
                    $groups = [];
                    $groups['Overview'] = [$item('admin.dashboard', 'admin.dashboard', 'dashboard', 'Dashboard')];
                    $sales = [];
                    if (Gate::allows('manage-orders')) { $sales[] = $item('admin.orders.index', 'admin.orders.*', 'orders', 'Orders'); }
                    if (Gate::allows('view-customers')) { $sales[] = $item('admin.customers.index', 'admin.customers.*', 'users', 'Customers'); }
                    if (Gate::allows('manage-orders')) {
                        $sales[] = $item('admin.reviews.index', 'admin.reviews.*', 'star', 'Reviews');
                        $sales[] = $item('admin.enquiries.index', 'admin.enquiries.*', 'mail', 'Enquiries');
                    }
                    if ($sales) { $groups['Sales'] = $sales; }
                    if (Gate::allows('manage-catalogue')) {
                        $groups['Catalogue'] = [
                            $item('admin.products.index', 'admin.products.*', 'box', 'Products'),
                            $item('admin.product-imports.index', 'admin.product-imports.*', 'upload', 'Import products'),
                            $item('admin.categories.index', 'admin.categories.*', 'tag', 'Categories'),
                            $item('admin.brands.index', 'admin.brands.*', 'award', 'Brands'),
                            $item('admin.attributes.index', 'admin.attributes.*', 'sliders', 'Attributes'),
                        ];
                    }
                    if (Gate::allows('manage-settings')) {
                        $groups['Store'] = [
                            $item('admin.banners.index', 'admin.banners.*', 'image', 'Homepage banners'),
                            $item('admin.pages.index', 'admin.pages.*', 'doc', 'Support pages'),
                            $item('admin.areas.index', 'admin.areas.*', 'pin', 'Delivery areas'),
                            $item('admin.staff.index', 'admin.staff.*', 'lock', 'Staff'),
                            $item('admin.settings.edit', 'admin.settings.*', 'cog', 'Settings'),
                        ];
                    }
                @endphp
                <nav class="flex-1 px-3 pb-4" aria-label="Admin">
                    @foreach ($groups as $label => $links)
                        <div class="{{ $group }}">{{ $label }}</div>
                        <ul class="space-y-0.5">
                            @foreach ($links as $l)
                                <li><a href="{{ $l['href'] }}" class="{{ $l['class'] }}" @if ($l['active']) aria-current="page" @endif>
                                    <x-icon :name="$l['icon']" class="w-4 h-4 shrink-0 {{ $l['active'] ? 'text-brand' : '' }}" />{{ $l['label'] }}</a></li>
                            @endforeach
                        </ul>
                    @endforeach
                    <div class="mt-5 pt-3 border-t border-white/10">
                        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="{{ $link(false) }}"><x-icon name="external" class="w-4 h-4 shrink-0" />View store</a>
                    </div>
                </nav>

                <div class="p-4 border-t border-white/10 flex items-center gap-3 shrink-0">
                    <span class="w-9 h-9 rounded-full bg-white/10 text-white flex items-center justify-center text-sm font-bold" aria-hidden="true">{{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-medium text-white truncate">{{ Auth::user()->name }}</div>
                        <div class="text-xs text-gray-500">{{ Auth::user()->role->label() }}</div>
                        @if (Auth::user()->hasTwoFactor())
                            <a href="{{ route('admin.two-factor.edit') }}" class="inline-flex min-h-[2.75rem] items-center text-xs text-gray-400 underline hover:text-white md:min-h-0" @if (request()->routeIs('admin.two-factor.*')) aria-current="page" @endif>Second login step</a>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="touch-target text-gray-400 hover:text-white -me-2" aria-label="Log out" title="Log out"><x-icon name="logout" class="w-4 h-4" /></button>
                    </form>
                </div>
            </aside>

            <main id="admin-main" class="flex-1 min-w-0 px-4 py-5 md:px-8 md:py-8 pb-[calc(1.25rem+env(safe-area-inset-bottom))]">
                <div class="max-w-6xl mx-auto">
                    <div class="mb-5 md:mb-6 flex flex-wrap items-end justify-between gap-3">
                        <div class="min-w-0">
                            <h1 class="text-xl md:text-2xl font-extrabold tracking-tight">{{ $title }}</h1>
                            @if ($subtitle)<p class="mt-1 text-sm text-gray-500">{{ $subtitle }}</p>@endif
                        </div>
                        @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
                    </div>

                    @if (session('error'))
                        <div class="adm-alert bg-brand/5 border-brand text-brand-dark mb-4" role="alert">{{ session('error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="adm-alert bg-brand/5 border-brand text-brand-dark mb-4" role="alert">
                            <ul class="list-disc ps-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <x-form-expired class="mb-4" />
                    {{ $slot }}
                </div>
            </main>
        </div>
        @if (session('success'))
            <x-admin.toast :message="session('success')" />
        @endif
    </body>
</html>
