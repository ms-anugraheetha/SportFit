<x-store-layout>
    {{-- Hero --}}
    @if ($banner && $banner->desktop_url)
        <section class="relative bg-gray-900 text-white">
            <picture>
                @if ($banner->mobile_url)<source media="(max-width: 640px)" srcset="{{ $banner->mobile_url }}">@endif
                <img src="{{ $banner->desktop_url }}" alt="{{ $banner->localized('title') }}" class="w-full h-72 md:h-[28rem] object-cover opacity-70">
            </picture>
            <div class="absolute inset-0 flex items-center">
                <div class="max-w-7xl mx-auto px-4 w-full">
                    @include('partials.hero-text', ['banner' => $banner])
                </div>
            </div>
        </section>
    @else
        <section class="bg-gray-900 text-white">
            <div class="max-w-7xl mx-auto px-4 py-20">
                @if ($banner)
                    @include('partials.hero-text', ['banner' => $banner])
                @else
                    <h1 class="text-3xl md:text-5xl font-bold">{{ config('app.name') }}</h1>
                    <p class="mt-3 text-lg text-gray-300">{{ __('Premium fitness equipment') }}</p>
                    <a href="{{ route('products.index') }}" class="inline-block mt-6 bg-white text-gray-900 px-6 py-2 rounded font-medium">{{ __('Shop now') }}</a>
                @endif
            </div>
        </section>
    @endif

    {{-- Categories --}}
    @if ($categories->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 mt-10">
            <h2 class="text-xl font-bold mb-4">{{ __('Shop by Category') }}</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                       class="border rounded-lg p-6 text-center font-medium hover:bg-gray-50 hover:shadow transition">
                        {{ $category->localized('name') }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Product shelves (only shown when they have products) --}}
    @foreach ($sections as $heading => $products)
        @if ($products->isNotEmpty())
            <section class="max-w-7xl mx-auto px-4 mt-10">
                <div class="flex items-end justify-between mb-4">
                    <h2 class="text-xl font-bold">{{ $heading }}</h2>
                    <a href="{{ route('products.index') }}" class="text-sm text-gray-600 hover:text-gray-900">{{ __('View all') }}</a>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
</x-store-layout>
