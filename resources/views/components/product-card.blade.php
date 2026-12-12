@props(['product'])
@php
    $variants = $product->variants;
    $min = $variants->min('price_minor');
    $max = $variants->max('price_minor');
@endphp
<a href="{{ route('products.show', $product->slug) }}" class="group block border rounded-lg overflow-hidden hover:shadow-lg transition bg-white">
    <div class="aspect-square bg-gray-100 flex items-center justify-center text-gray-400 overflow-hidden">
        @if ($product->primary_image)
            <img src="{{ $product->primary_image->url }}" alt="{{ $product->localized('name') }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition">
        @else
            {{ __('No Image') }}
        @endif
    </div>
    <div class="p-4">
        <h2 class="font-semibold">{{ $product->localized('name') }}</h2>
        <p class="text-sm text-gray-500">{{ $product->category->localized('name') }}</p>
        @if ($variants->isNotEmpty())
            <p class="mt-2 font-bold">
                @if ($min !== $max){{ __('From') }} @endif{{ \App\Support\Money::format($min) }}
            </p>
        @endif
        @if (($product->reviews_count ?? 0) > 0)
            <p class="text-sm text-amber-600 mt-1">★ {{ number_format($product->reviews_avg_rating, 1) }} <span class="text-gray-400">({{ $product->reviews_count }})</span></p>
        @endif
        @unless ($product->in_stock)
            <p class="text-sm text-red-600 mt-1">{{ __('Out of Stock') }}</p>
        @endunless
    </div>
</a>
