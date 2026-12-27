@props(['product'])
@php
    $variants = $product->variants;
    $min = $variants->min('price_minor');
    $max = $variants->max('price_minor');
    $name = $product->localized('name');
    $user = auth()->user();
    $saved = app(\App\Services\WishlistService::class)->has($user, $product->id);
    $single = $variants->count() === 1 ? $variants->first() : null;
@endphp
<article class="group relative flex flex-col bg-sand rounded-lg overflow-hidden">
    <a href="{{ route('products.show', $product->slug) }}" data-photo class="relative block aspect-square bg-gray-100 flex items-center justify-center text-gray-400 overflow-hidden" tabindex="-1" aria-hidden="true">
        @if ($product->primary_image)
            <img src="{{ $product->primary_image->url }}" alt="" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition">
        @else
            <span class="text-sm">{{ __('No Image') }}</span>
        @endif
    </a>

    {{-- Heart: logged-in customers toggle; guests are sent to log in first and the product is saved afterwards. --}}
    <div class="absolute top-1 end-1 sm:top-2 sm:end-2">
        @auth
            <form method="POST" action="{{ route('wishlist.toggle', $product->slug) }}" data-wishlist-toggle data-label-on="{{ __('Remove from wishlist') }}" data-label-off="{{ __('Add to wishlist') }}">
                @csrf
                <button type="submit" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                        aria-label="{{ $saved ? __('Remove from wishlist') : __('Add to wishlist') }}"
                        class="w-11 h-11 flex items-center justify-center hover:text-brand group/heart {{ $saved ? 'text-brand' : 'text-gray-500' }}">
                    <svg class="w-9 h-9 p-2 rounded-full bg-white shadow" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="{{ $saved ? 'currentColor' : 'none' }}"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
                </button>
            </form>
        @else
            <a href="{{ route('wishlist.save', $product->slug) }}" aria-label="{{ __('Add to wishlist') }}"
               class="w-11 h-11 flex items-center justify-center text-gray-500 hover:text-brand group/heart">
                <svg class="w-9 h-9 p-2 rounded-full bg-white shadow" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
            </a>
        @endauth
    </div>

    <div class="p-3 sm:p-4 flex flex-col flex-1">
        <h2 class="font-bold leading-snug text-sm sm:text-base line-clamp-2"><a href="{{ route('products.show', $product->slug) }}" class="hover:text-brand">{{ $name }}</a></h2>
        <p class="text-xs text-gray-500 mt-0.5">{{ $product->category?->localized('name') }}</p>
        @if (($product->reviews_count ?? 0) > 0)
            <p class="text-sm text-amber-600 mt-1" aria-label="{{ __('Rated :rating out of 5', ['rating' => number_format($product->reviews_avg_rating, 1)]) }}">★ {{ number_format($product->reviews_avg_rating, 1) }} <span class="text-gray-400">({{ $product->reviews_count }})</span></p>
        @endif
        @if ($variants->isNotEmpty())
            <p class="mt-2 font-extrabold text-base sm:text-lg">
                @if ($min !== $max){{ __('From') }} @endif{{ \App\Support\Money::format($min) }}
            </p>
        @endif

        <div class="mt-auto pt-3 sm:pt-4">
            @if (! $product->in_stock)
                <p class="text-sm font-semibold text-red-600">{{ __('Out of Stock') }}</p>
            @elseif ($single)
                <form method="POST" action="{{ route('cart.add') }}" data-cart-add>
                    @csrf
                    <input type="hidden" name="product_variant_id" value="{{ $single->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn-outline w-full text-ink bg-white !px-2 sm:!px-5 !text-xs sm:!text-sm">{{ __('Add to Cart') }}</button>
                </form>
            @else
                <a href="{{ route('products.show', $product->slug) }}" class="btn-outline w-full text-ink bg-white !px-2 sm:!px-5 !text-xs sm:!text-sm">{{ __('Choose options') }}</a>
            @endif
        </div>
    </div>
</article>
