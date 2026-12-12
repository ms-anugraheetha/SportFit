@php
    $variantData = $product->variants->map(fn ($v) => [
        'id' => $v->id,
        'label' => $v->label,
        'price' => \App\Support\Money::format($v->price_minor),
        'stock' => $v->available_quantity,
        'low' => $v->is_low_stock,
    ])->values();
    $firstInStock = $product->variants->first(fn ($v) => $v->available_quantity > 0) ?? $product->variants->first();
    $showPicker = $product->variants->count() > 1 || ($product->variants->count() === 1 && $product->variants->first()->attributeValues->isNotEmpty());
@endphp
<x-store-layout :title="$product->localized('name')">
    <div class="max-w-5xl mx-auto px-4 py-8">
        <a href="{{ route('products.index') }}" class="text-sm text-gray-500">{!! in_array(app()->getLocale(), config('sportfit.rtl_locales'), true) ? '&rarr;' : '&larr;' !!} {{ __('Back to all products') }}</a>

        @if (session('success'))
            <div class="bg-green-100 text-green-800 px-4 py-2 rounded mt-4">{{ session('success') }}
                <a href="{{ route('cart.index') }}" class="underline ms-2">{{ __('View cart') }}</a>
            </div>
        @endif
        @if (session('error'))
            <div class="bg-red-100 text-red-800 px-4 py-2 rounded mt-4">{{ session('error') }}</div>
        @endif

        <div class="grid md:grid-cols-2 gap-8 mt-4">
            {{-- Gallery --}}
            <div x-data="{ main: @js($product->primary_image?->url) }">
                <div class="aspect-square bg-gray-100 rounded flex items-center justify-center text-gray-400 overflow-hidden">
                    <template x-if="main"><img :src="main" alt="{{ $product->localized('name') }}" class="w-full h-full object-cover"></template>
                    <template x-if="!main"><span>{{ __('No Image') }}</span></template>
                </div>
                @if ($product->images->count() > 1)
                    <div class="flex gap-2 mt-2 flex-wrap">
                        @foreach ($product->images as $image)
                            <button type="button" @click="main = @js($image->url)" class="border rounded overflow-hidden" :class="main === @js($image->url) ? 'ring-2 ring-gray-900' : ''">
                                <img src="{{ $image->url }}" alt="" class="w-16 h-16 object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Details --}}
            <div x-data="{ selected: {{ $firstInStock?->id ?? 'null' }}, variants: @js($variantData), qty: 1,
                           get current() { return this.variants.find(v => v.id === this.selected) } }">
                <h1 class="text-2xl font-bold">{{ $product->localized('name') }}</h1>
                <p class="text-gray-500">{{ $product->category->localized('name') }}</p>

                @if ($product->variants->isEmpty())
                    <p class="mt-6 text-red-600">{{ __('Out of Stock') }}</p>
                @else
                    <p class="mt-4 text-2xl font-bold" x-text="current ? current.price : ''"></p>

                    @if ($showPicker)
                        <div class="mt-4 flex flex-wrap gap-2" role="radiogroup">
                            @foreach ($product->variants as $variant)
                                <button type="button" @click="selected = {{ $variant->id }}; qty = 1"
                                        class="border rounded px-3 py-2 text-sm {{ $variant->available_quantity <= 0 ? 'text-gray-400 line-through' : '' }}"
                                        :class="selected === {{ $variant->id }} ? 'border-gray-900 ring-1 ring-gray-900' : 'border-gray-300'">
                                    {{ $variant->label }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <p class="mt-3 text-sm">
                        <span x-show="current && current.stock <= 0" class="text-red-600">{{ __('Out of Stock') }}</span>
                        <span x-show="current && current.stock > 0 && current.low" class="text-amber-600">{{ __('Low stock') }}</span>
                        <span x-show="current && current.stock > 0 && !current.low" class="text-green-700">{{ __('In stock') }}</span>
                    </p>

                    <form method="POST" action="{{ route('cart.add') }}" class="mt-4 flex items-center gap-3">
                        @csrf
                        <input type="hidden" name="product_variant_id" :value="selected">
                        <input type="number" name="quantity" x-model.number="qty" min="1" :max="current ? Math.min(current.stock, 99) : 1"
                               class="w-20 border-gray-300 rounded px-2 py-2">
                        <button type="submit" class="bg-brand hover:bg-brand-dark font-bold text-white px-6 py-2 rounded disabled:opacity-40"
                                :disabled="!current || current.stock <= 0">{{ __('Add to Cart') }}</button>
                    </form>
                @endif

                @if ($product->localized('short_description'))
                    <p class="mt-6 font-medium">{{ $product->localized('short_description') }}</p>
                @endif
                <p class="mt-3 text-gray-700 whitespace-pre-line">{{ $product->localized('description') ?: __('No description available.') }}</p>
                @if ($product->dispatch_time)
                    <p class="mt-4 text-sm text-gray-500">{{ __('Dispatch time') }}: {{ $product->dispatch_time }}</p>
                @endif
            </div>
        </div>

        <div class="mt-12" id="reviews">
            <div class="flex flex-wrap items-baseline justify-between gap-3 mb-4">
                <h2 class="text-xl font-semibold">{{ __('Reviews') }}
                    @if ($product->reviews_count)
                        <span class="text-base font-normal text-amber-600">★ {{ number_format($product->reviews_avg_rating, 1) }}</span>
                        <span class="text-base font-normal text-gray-500">({{ $product->reviews_count }})</span>
                    @endif
                </h2>
                <a href="{{ route('enquiries.create', ['type' => 'callback', 'product' => $product->slug]) }}" class="text-sm underline">{{ __('Request a callback') }}</a>
            </div>

            @forelse ($product->reviews as $review)
                <div class="border-b py-3">
                    <p class="font-medium">
                        <span class="text-amber-600">{{ str_repeat('★', (int) $review->rating) }}</span><span class="text-gray-300">{{ str_repeat('★', 5 - (int) $review->rating) }}</span>
                        <span class="ms-2">{{ $review->reviewer_name ?? $review->user?->first_name ?? __('Customer') }}</span>
                        @if ($review->verified_purchase)<span class="ms-2 text-xs bg-green-100 text-green-800 px-2 py-0.5 rounded">{{ __('Verified Buyer') }}</span>@endif
                    </p>
                    <p class="text-gray-600 whitespace-pre-line">{{ $review->review }}</p>
                    @if ($review->images->isNotEmpty())
                        <div class="flex gap-2 mt-2">@foreach ($review->images as $img)<a href="{{ $img->url }}" target="_blank"><img src="{{ $img->url }}" alt="" loading="lazy" class="h-20 w-20 object-cover rounded"></a>@endforeach</div>
                    @endif
                </div>
            @empty
                <p class="text-gray-500">{{ __('No reviews yet. Be the first to review this product.') }}</p>
            @endforelse

            @if (session('success'))
                <div class="bg-green-100 text-green-800 px-4 py-3 rounded mt-4">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('reviews.store', $product->slug) }}" enctype="multipart/form-data" class="mt-6 max-w-xl space-y-3" x-data="{ rating: {{ (int) old('rating', 5) }} }">
                @csrf
                <h3 class="font-semibold">{{ __('Write a review') }}</h3>
                @if ($errors->any())
                    <div class="bg-red-100 text-red-800 px-4 py-2 rounded"><ul class="list-disc ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                <div>
                    <label class="block text-sm font-medium">{{ __('Your rating') }}</label>
                    <input type="hidden" name="rating" :value="rating">
                    <div class="flex gap-1 text-2xl">
                        @foreach (range(1, 5) as $n)
                            <button type="button" @click="rating = {{ $n }}" :class="rating >= {{ $n }} ? 'text-amber-500' : 'text-gray-300'" aria-label="{{ $n }}">★</button>
                        @endforeach
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium" for="reviewer_name">{{ __('Full name') }}</label>
                        <input id="reviewer_name" name="reviewer_name" required value="{{ old('reviewer_name', auth()->user()?->name) }}" class="mt-1 w-full border-gray-300 rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium" for="reviewer_email">{{ __('Email') }}</label>
                        <input id="reviewer_email" name="reviewer_email" type="email" required dir="ltr" value="{{ old('reviewer_email', auth()->user()?->email) }}" class="mt-1 w-full border-gray-300 rounded">
                        <p class="text-xs text-gray-500 mt-1">{{ __('Not shown. Used to confirm you bought this product.') }}</p>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium" for="review">{{ __('Your review') }}</label>
                    <textarea id="review" name="review" rows="4" required class="mt-1 w-full border-gray-300 rounded">{{ old('review') }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium" for="images">{{ __('Photos (optional, up to 3)') }}</label>
                    <input id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png" class="mt-1 text-sm">
                </div>
                <button type="submit" class="bg-brand hover:bg-brand-dark font-bold text-white px-5 py-2 rounded">{{ __('Submit review') }}</button>
            </form>
        </div>

        @if ($related->isNotEmpty())
            <div class="mt-12">
                <h2 class="text-xl font-semibold mb-4">{{ __('Related products') }}</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-store-layout>
