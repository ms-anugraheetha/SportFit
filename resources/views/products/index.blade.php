@php
    $title = $activeCategory ? $activeCategory->localized('name') : (request('search') ? __('Search results') : __('All products'));
    $priceActive = filled(request('min_price')) || filled(request('max_price'));
    $stockActive = request('availability') === 'in_stock';
    $filtersActive = $activeCategory || $priceActive || $stockActive;
@endphp
<x-store-layout :title="$title" :flash="true">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <nav class="text-xs text-gray-500 mb-4" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}" class="hover:text-brand">{{ __('Home') }}</a> /
            <a href="{{ route('products.index') }}" class="hover:text-brand">{{ __('Shop') }}</a>
            @if ($activeCategory) / <span class="text-ink">{{ $activeCategory->localized('name') }}</span>@endif
        </nav>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="heading-display text-3xl">{{ $title }}</h1>
                <p class="mt-1 text-sm text-gray-500">{{ trans_choice(':count product|:count products', $products->total(), ['count' => $products->total()]) }}</p>
                @if ($activeCategory?->localized('description'))
                    <p class="mt-3 max-w-2xl text-gray-600">{{ $activeCategory->localized('description') }}</p>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('products.index') }}" class="mt-6 flex flex-wrap items-center gap-2" x-data="{ open: null }" @keydown.escape="open = null" @click.outside="open = null">
            @if (request('search'))<input type="hidden" name="search" value="{{ request('search') }}">@endif

            {{-- Type (category) --}}
            <div class="relative">
                <button type="button" @click="open = open === 'type' ? null : 'type'" :aria-expanded="open === 'type'"
                        class="rounded-full px-4 py-2 text-sm font-semibold {{ $activeCategory ? 'bg-ink text-white' : 'bg-sand' }}">{{ __('Type') }} ▾</button>
                <div x-show="open === 'type'" x-cloak class="absolute start-0 z-20 mt-2 w-56 rounded-lg bg-white shadow-lg border p-3 space-y-2 text-sm">
                    <label class="flex items-center gap-2"><input type="radio" name="category" value="" @checked(! $activeCategory) class="text-brand focus:ring-brand"> {{ __('All Categories') }}</label>
                    @foreach ($categories as $cat)
                        <label class="flex items-center gap-2"><input type="radio" name="category" value="{{ $cat->slug }}" @checked($activeCategory?->id === $cat->id) class="text-brand focus:ring-brand"> {{ $cat->localized('name') }}</label>
                    @endforeach
                    <button class="btn-brand w-full">{{ __('Apply') }}</button>
                </div>
            </div>

            {{-- Price (KWD) --}}
            <div class="relative">
                <button type="button" @click="open = open === 'price' ? null : 'price'" :aria-expanded="open === 'price'"
                        class="rounded-full px-4 py-2 text-sm font-semibold {{ $priceActive ? 'bg-ink text-white' : 'bg-sand' }}">{{ __('Price') }} ▾</button>
                <div x-show="open === 'price'" x-cloak class="absolute start-0 z-20 mt-2 w-64 rounded-lg bg-white shadow-lg border p-3 space-y-3 text-sm">
                    <div class="flex items-center gap-2" dir="ltr">
                        <input type="number" name="min_price" value="{{ request('min_price') }}" min="0" step="0.001" inputmode="decimal" placeholder="{{ __('Min') }} KWD" aria-label="{{ __('Minimum price') }}" class="w-full rounded border-gray-300 text-sm focus:border-brand focus:ring-brand">
                        <span>–</span>
                        <input type="number" name="max_price" value="{{ request('max_price') }}" min="0" step="0.001" inputmode="decimal" placeholder="{{ __('Max') }} KWD" aria-label="{{ __('Maximum price') }}" class="w-full rounded border-gray-300 text-sm focus:border-brand focus:ring-brand">
                    </div>
                    <button class="btn-brand w-full">{{ __('Apply') }}</button>
                </div>
            </div>

            {{-- Availability --}}
            <div class="relative">
                <button type="button" @click="open = open === 'stock' ? null : 'stock'" :aria-expanded="open === 'stock'"
                        class="rounded-full px-4 py-2 text-sm font-semibold {{ $stockActive ? 'bg-ink text-white' : 'bg-sand' }}">{{ __('Availability') }} ▾</button>
                <div x-show="open === 'stock'" x-cloak class="absolute start-0 z-20 mt-2 w-56 rounded-lg bg-white shadow-lg border p-3 space-y-3 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" name="availability" value="in_stock" @checked($stockActive) class="rounded text-brand focus:ring-brand"> {{ __('In stock only') }}</label>
                    <button class="btn-brand w-full">{{ __('Apply') }}</button>
                </div>
            </div>

            @if ($filtersActive || request('search'))
                <a href="{{ route('products.index') }}" class="text-sm underline text-gray-600 hover:text-brand">{{ __('Clear filters') }}</a>
            @endif

            <div class="ms-auto flex items-center gap-2 text-sm">
                <label for="sort" class="text-gray-500">{{ __('Sort by') }}</label>
                <select id="sort" name="sort" @change="$el.form.submit()" class="rounded-full border-0 bg-sand py-2 ps-4 pe-8 text-sm font-semibold focus:ring-brand">
                    <option value="newest" @selected($sort === 'newest')>{{ __('Newest') }}</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>{{ __('Price: Low to High') }}</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>{{ __('Price: High to Low') }}</option>
                    <option value="name_asc" @selected($sort === 'name_asc')>{{ __('Name: A-Z') }}</option>
                    <option value="name_desc" @selected($sort === 'name_desc')>{{ __('Name: Z-A') }}</option>
                </select>
                <noscript><button class="btn-brand">{{ __('Apply') }}</button></noscript>
            </div>
        </form>

        <div id="product-grid" class="mt-8 grid grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
            @include('products._cards')
        </div>

        @if ($products->total() > 0)
            <div class="mt-10 text-center" x-data="{ next: @js($products->nextPageUrl()), shown: {{ (int) $products->lastItem() }}, loading: false, failed: false,
                async more() {
                    if (this.loading || ! this.next) return;
                    this.loading = true; this.failed = false;
                    try {
                        const r = await fetch(this.next, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
                        if (! r.ok) throw new Error('bad response');
                        const d = await r.json();
                        document.getElementById('product-grid').insertAdjacentHTML('beforeend', d.html);
                        this.next = d.next; this.shown = d.shown;
                    } catch (e) { this.failed = true; }
                    this.loading = false;
                } }">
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
