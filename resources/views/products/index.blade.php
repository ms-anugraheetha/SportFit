@php
    $title = $activeCategory ? $activeCategory->localized('name') : (request('search') ? __('Search results') : __('All products'));
    $pageDescription = $activeCategory
        ? ($activeCategory->localized('description') ?: __('Shop :category in Kuwait at SportFit. Prices in KWD, delivered to your door.', ['category' => $activeCategory->localized('name')]))
        : __('Browse all SportFit fitness equipment in Kuwait. Prices in KWD, delivered to your door.');
    $priceActive = filled(request('min_price')) || filled(request('max_price'));
    $stockActive = request('availability') === 'in_stock';
    $brandActive = $activeBrands !== [];
    $filtersActive = $activeCategory || $brandActive || $priceActive || $stockActive;
    $parentCategory = $activeCategory?->isSubcategory() ? $activeCategory->parent : null;
    // Type links go straight to the category, keeping the other filters (no Apply button).
    $typeUrl = fn (?string $slug) => route('products.index', array_filter(array_merge(request()->except(['category', 'page']), ['category' => $slug]), fn ($v) => filled($v)));
    $typeLink = fn (bool $current) => 'flex items-center gap-3 min-h-[2.75rem] rounded-md px-2 hover:bg-sand '.($current ? 'font-bold text-brand' : '');
@endphp
<x-store-layout :title="$title" :description="$pageDescription" :flash="true">
    <div class="container-page py-5 md:py-8">
        <nav class="text-xs text-gray-500 mb-4" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}" class="hover:text-brand">{{ __('Home') }}</a> /
            <a href="{{ route('products.index') }}" class="hover:text-brand">{{ __('Shop') }}</a>
            @if ($parentCategory) / <a href="{{ route('products.index', ['category' => $parentCategory->slug]) }}" class="hover:text-brand">{{ $parentCategory->localized('name') }}</a>@endif
            @if ($activeCategory) / <span class="text-ink">{{ $activeCategory->localized('name') }}</span>@endif
        </nav>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="heading-display text-2xl md:text-3xl">{{ $title }}</h1>
                <p class="mt-1 text-sm text-gray-500">{{ trans_choice(':count product|:count products', $products->total(), ['count' => $products->total()]) }}</p>
                @if ($activeCategory?->localized('description'))
                    <p class="mt-3 max-w-2xl text-gray-600">{{ $activeCategory->localized('description') }}</p>
                @endif
            </div>
        </div>

        {{-- Filters: chips with dropdowns from tablet up; one bottom sheet on phones. Same inputs, one form. --}}
        <form method="GET" action="{{ route('products.index') }}" class="mt-4 md:mt-6 flex flex-wrap items-center gap-2"
              x-data="{ open: null, sheet: false, desktop: window.matchMedia('(min-width: 768px)').matches,
                        init() {
                            const q = window.matchMedia('(min-width: 768px)');
                            q.addEventListener('change', e => { this.desktop = e.matches; if (e.matches) this.sheet = false; });
                            this.$watch('sheet', on => {
                                document.body.classList.toggle('overflow-hidden', on && ! this.desktop);
                                if (on) this.$nextTick(() => this.$refs.sheetClose.focus());
                            });
                        },
                        closeSheet() { this.sheet = false; this.$nextTick(() => this.$refs.filterBtn.focus()); } }"
              @keydown.escape="sheet ? closeSheet() : (open = null)" @click.outside="open = null">
            @if (request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif
            @if ($activeCategory)<input type="hidden" name="category" value="{{ $activeCategory->slug }}">@endif

            <button type="button" x-ref="filterBtn" @click="sheet = true" class="md:hidden inline-flex items-center gap-2 min-h-[2.75rem] rounded-full px-4 text-sm font-semibold {{ $filtersActive ? 'bg-ink text-white' : 'bg-sand' }}" aria-haspopup="dialog">
                <x-icon name="filter" class="w-4 h-4" />{{ __('Filters') }}@if ($filtersActive) <span class="bg-brand text-white rounded-full w-5 h-5 text-xs flex items-center justify-center">{{ (int) (bool) $activeCategory + (int) $brandActive + (int) $priceActive + (int) $stockActive }}</span>@endif
            </button>

            <div x-show="sheet" x-cloak class="fixed inset-0 z-40 bg-black/50 md:hidden" @click="closeSheet()"></div>

            <div class="hidden md:flex md:flex-wrap md:items-center md:gap-2"
                 :class="sheet && ! desktop && 'max-md:!flex max-md:flex-col max-md:fixed max-md:inset-x-0 max-md:bottom-0 max-md:z-50 max-md:max-h-[88svh] max-md:overflow-y-auto max-md:overscroll-contain max-md:bg-white max-md:rounded-t-2xl max-md:p-4 max-md:pb-[calc(1rem+env(safe-area-inset-bottom))] max-md:gap-5'"
                 :role="sheet && ! desktop ? 'dialog' : null" :aria-modal="sheet && ! desktop ? 'true' : null" aria-label="{{ __('Filters') }}">

                <div class="flex items-center justify-between md:hidden">
                    <h2 class="heading-display text-lg">{{ __('Filters') }}</h2>
                    <button type="button" x-ref="sheetClose" @click="closeSheet()" class="touch-target -me-2" aria-label="{{ __('Close') }}"><x-icon name="close" class="w-6 h-6" /></button>
                </div>

                {{-- Type (category) --}}
                <div class="relative">
                    <button type="button" @click="open = open === 'type' ? null : 'type'" :aria-expanded="open === 'type'"
                            class="hidden md:inline-flex items-center min-h-[2.75rem] rounded-full px-4 text-sm font-semibold {{ $activeCategory ? 'bg-ink text-white' : 'bg-sand' }}">{{ $activeCategory ? $activeCategory->localized('name') : __('Type') }} ▾</button>
                    <h3 class="md:hidden text-sm font-bold uppercase tracking-wide mb-2">{{ __('Type') }}</h3>
                    <div x-show="desktop ? open === 'type' : true" x-cloak class="md:absolute md:start-0 md:z-20 md:mt-2 md:w-72 md:max-h-[70vh] md:overflow-y-auto md:rounded-lg md:bg-white md:shadow-lg md:border md:p-3 space-y-1 text-sm">
                        <a href="{{ $typeUrl(null) }}" class="{{ $typeLink(! $activeCategory) }}" @if (! $activeCategory) aria-current="page" @endif>{{ __('All Categories') }}</a>
                        @foreach ($categories as $cat)
                            <a href="{{ $typeUrl($cat->slug) }}" data-category="{{ $cat->slug }}" class="{{ $typeLink($activeCategory?->id === $cat->id) }} font-semibold" @if ($activeCategory?->id === $cat->id) aria-current="page" @endif>{{ $cat->localized('name') }}</a>
                            @foreach ($cat->children as $sub)
                                <a href="{{ $typeUrl($sub->slug) }}" data-category="{{ $sub->slug }}" class="{{ $typeLink($activeCategory?->id === $sub->id) }} ps-5" @if ($activeCategory?->id === $sub->id) aria-current="page" @endif>
                                    <img src="{{ $sub->display_image_url }}" alt="" loading="lazy" width="36" height="36" class="w-9 h-9 shrink-0 rounded-full object-cover bg-sand">
                                    <span class="min-w-0">{{ $sub->localized('name') }}</span>
                                </a>
                            @endforeach
                        @endforeach
                    </div>
                </div>

                {{-- Brand: shown once a visible product has one --}}
                @if ($brands->isNotEmpty())
                    <div class="relative">
                        <button type="button" @click="open = open === 'brand' ? null : 'brand'" :aria-expanded="open === 'brand'"
                                class="hidden md:inline-flex items-center min-h-[2.75rem] rounded-full px-4 text-sm font-semibold {{ $brandActive ? 'bg-ink text-white' : 'bg-sand' }}">{{ __('Brand') }}@if ($brandActive) ({{ count($activeBrands) }})@endif ▾</button>
                        <h3 class="md:hidden text-sm font-bold uppercase tracking-wide mb-2">{{ __('Brand') }}</h3>
                        <div x-show="desktop ? open === 'brand' : true" x-cloak class="md:absolute md:start-0 md:z-20 md:mt-2 md:w-64 md:rounded-lg md:bg-white md:shadow-lg md:border md:p-3 space-y-3 text-sm">
                            <div class="md:max-h-[50vh] md:overflow-y-auto">
                                @foreach ($brands as $brand)
                                    <label class="flex items-center gap-3 min-h-[2.75rem]"><input type="checkbox" name="brand[]" value="{{ $brand->slug }}" @checked(in_array($brand->slug, $activeBrands, true)) class="rounded text-brand focus:ring-brand"> {{ $brand->localized('name') }}</label>
                                @endforeach
                            </div>
                            <button class="btn-brand w-full hidden md:inline-flex">{{ __('Apply') }}</button>
                        </div>
                    </div>
                @endif

                {{-- Price (KWD) --}}
                <div class="relative">
                    <button type="button" @click="open = open === 'price' ? null : 'price'" :aria-expanded="open === 'price'"
                            class="hidden md:inline-flex items-center min-h-[2.75rem] rounded-full px-4 text-sm font-semibold {{ $priceActive ? 'bg-ink text-white' : 'bg-sand' }}">{{ __('Price') }} ▾</button>
                    <h3 class="md:hidden text-sm font-bold uppercase tracking-wide mb-2">{{ __('Price') }} (KWD)</h3>
                    <div x-show="desktop ? open === 'price' : true" x-cloak class="md:absolute md:start-0 md:z-20 md:mt-2 md:w-64 md:rounded-lg md:bg-white md:shadow-lg md:border md:p-3 space-y-3 text-sm">
                        <div class="flex items-center gap-2" dir="ltr">
                            <input type="number" name="min_price" value="{{ request('min_price') }}" min="0" step="0.001" inputmode="decimal" placeholder="{{ __('Min') }} KWD" aria-label="{{ __('Minimum price') }}" class="w-full rounded border-gray-300 focus:border-brand focus:ring-brand">
                            <span>–</span>
                            <input type="number" name="max_price" value="{{ request('max_price') }}" min="0" step="0.001" inputmode="decimal" placeholder="{{ __('Max') }} KWD" aria-label="{{ __('Maximum price') }}" class="w-full rounded border-gray-300 focus:border-brand focus:ring-brand">
                        </div>
                        <button class="btn-brand w-full hidden md:inline-flex">{{ __('Apply') }}</button>
                    </div>
                </div>

                {{-- Availability --}}
                <div class="relative">
                    <button type="button" @click="open = open === 'stock' ? null : 'stock'" :aria-expanded="open === 'stock'"
                            class="hidden md:inline-flex items-center min-h-[2.75rem] rounded-full px-4 text-sm font-semibold {{ $stockActive ? 'bg-ink text-white' : 'bg-sand' }}">{{ __('Availability') }} ▾</button>
                    <h3 class="md:hidden text-sm font-bold uppercase tracking-wide mb-2">{{ __('Availability') }}</h3>
                    <div x-show="desktop ? open === 'stock' : true" x-cloak class="md:absolute md:start-0 md:z-20 md:mt-2 md:w-56 md:rounded-lg md:bg-white md:shadow-lg md:border md:p-3 space-y-3 text-sm">
                        <label class="flex items-center gap-3 min-h-[2.75rem]"><input type="checkbox" name="availability" value="in_stock" @checked($stockActive) class="rounded text-brand focus:ring-brand"> {{ __('In stock only') }}</label>
                        <button class="btn-brand w-full hidden md:inline-flex">{{ __('Apply') }}</button>
                    </div>
                </div>

                <div class="flex gap-3 md:hidden sticky bottom-0 bg-white pt-2">
                    @if ($filtersActive)<a href="{{ route('products.index', array_filter(['search' => request('search')])) }}" class="btn-outline flex-1">{{ __('Clear filters') }}</a>@endif
                    <button class="btn-brand flex-1">{{ __('Apply') }}</button>
                </div>
            </div>

            @if ($filtersActive || request('search'))
                <a href="{{ route('products.index') }}" class="hidden md:inline-flex items-center min-h-[2.75rem] text-sm underline text-gray-600 hover:text-brand">{{ __('Clear filters') }}</a>
            @endif

            <div class="ms-auto flex items-center gap-2 text-sm">
                <label for="sort" class="text-gray-500 hidden sm:block">{{ __('Sort by') }}</label>
                <select id="sort" name="sort" @change="$el.form.requestSubmit ? $el.form.requestSubmit() : $el.form.submit()" aria-label="{{ __('Sort by') }}" class="rounded-full border-0 bg-sand py-2 ps-4 pe-8 text-sm font-semibold focus:ring-brand max-w-[11rem] sm:max-w-none">
                    <option value="newest" @selected($sort === 'newest')>{{ __('Newest') }}</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>{{ __('Price: Low to High') }}</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>{{ __('Price: High to Low') }}</option>
                    <option value="name_asc" @selected($sort === 'name_asc')>{{ __('Name: A-Z') }}</option>
                    <option value="name_desc" @selected($sort === 'name_desc')>{{ __('Name: Z-A') }}</option>
                    @if ($brands->isNotEmpty())<option value="brand_asc" @selected($sort === 'brand_asc')>{{ __('Brand: A-Z') }}</option>@endif
                </select>
                <noscript><button class="btn-brand">{{ __('Apply') }}</button></noscript>
            </div>
        </form>

        <div id="product-grid" class="mt-5 md:mt-8 grid grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4 md:gap-6">
            @include('products._cards')
        </div>

        @if ($products->total() > 0)
            <div class="mt-10 text-center" x-data="showMore(@js($products->nextPageUrl()), {{ (int) $products->lastItem() }})">
                <p class="text-sm text-gray-500" aria-live="polite">{{ __('Showing') }} <span x-text="shown">{{ (int) $products->lastItem() }}</span> {{ __('of') }} {{ $products->total() }}</p>
                @if ($products->hasMorePages())
                    <a x-show="next" :href="next" @click.prevent="more()" class="btn-outline mt-4" :class="loading && 'opacity-60'">
                        <span x-show="! loading">{{ __('Show more') }}</span><span x-show="loading" x-cloak>{{ __('Loading...') }}</span>
                    </a>
                    <p x-show="failed" x-cloak class="mt-2 text-sm text-red-600" role="alert">{{ __('Could not load more products. Please try again.') }}</p>
                @endif
            </div>
        @endif
    </div>
</x-store-layout>
