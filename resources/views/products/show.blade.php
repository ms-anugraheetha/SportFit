@php
    $variantData = $product->variants->map(fn ($v) => [
        'id' => $v->id,
        'label' => $v->label,
        'price' => \App\Support\Money::format($v->price_minor),
        'stock' => $v->available_quantity,
        'low' => $v->is_low_stock,
    ])->values();
    $firstInStock = $product->variants->first(fn ($v) => $v->available_quantity > 0) ?? $product->variants->first();
    $gallery = collect([$product->primary_image])->merge($product->images)->filter()->pluck('url')->unique()->values();
    $showPicker = $product->variants->count() > 1 || ($product->variants->count() === 1 && $product->variants->first()->attributeValues->isNotEmpty());
@endphp
<x-store-layout :title="$product->localized('name')" :bottom-nav="false">
    <div class="max-w-5xl mx-auto px-4 py-4 md:py-8 pb-28 md:pb-8">
        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 min-h-[2.75rem] text-sm text-gray-500"><x-icon name="arrow" class="w-4 h-4 rotate-180 rtl:rotate-0" /> {{ __('Back to all products') }}</a>

        @if (session('success'))
            <div class="bg-green-100 text-green-800 px-4 py-2 rounded mt-4">{{ session('success') }}
                <a href="{{ route('cart.index') }}" class="underline ms-2">{{ __('View cart') }}</a>
            </div>
        @endif
        @if (session('error'))
            <div class="bg-red-100 text-red-800 px-4 py-2 rounded mt-4">{{ session('error') }}</div>
        @endif

        <div class="grid md:grid-cols-2 gap-5 md:gap-8 mt-2 md:mt-4">
            {{-- Gallery --}}
            <div x-data="gallery(@js($gallery))" class="min-w-0">
                <div class="relative aspect-square bg-gray-100 rounded-lg flex items-center justify-center text-gray-400 overflow-hidden -mx-4 rounded-none sm:mx-0 sm:rounded-lg touch-pan-y"
                     @touchstart.passive="start($event)" @touchend.passive="end($event)"
                     @keydown.left.prevent="go(index + (document.documentElement.dir === 'rtl' ? 1 : -1))" @keydown.right.prevent="go(index + (document.documentElement.dir === 'rtl' ? -1 : 1))" tabindex="0" role="group" aria-roledescription="carousel" aria-label="{{ __('Product photos') }}">
                    <template x-if="main"><img :src="main" alt="{{ $product->localized('name') }}" class="w-full h-full object-cover" fetchpriority="high" decoding="async"></template>
                    <template x-if="!main"><span>{{ __('No Image') }}</span></template>
                    @if ($gallery->count() > 1)
                        <span class="absolute bottom-3 end-3 rounded-full bg-black/60 text-white text-xs font-semibold px-2.5 py-1" aria-hidden="true" x-text="(index + 1) + ' / ' + images.length"></span>
                    @endif
                </div>
                @if ($gallery->count() > 1)
                    <div class="flex gap-2 mt-2 overflow-x-auto scrollbar-none snap-x pb-1">
                        @foreach ($gallery as $i => $url)
                            <button type="button" @click="index = {{ $i }}" class="shrink-0 snap-start border rounded overflow-hidden" :class="index === {{ $i }} ? 'ring-2 ring-ink' : ''" aria-label="{{ __('Photo :n', ['n' => $i + 1]) }}" :aria-current="index === {{ $i }}">
                                <img src="{{ $url }}" alt="" loading="lazy" class="w-16 h-16 object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Details --}}
            <div class="min-w-0" x-data="{ selected: {{ $firstInStock?->id ?? 'null' }}, variants: @js($variantData), qty: 1,
                           get current() { return this.variants.find(v => v.id === this.selected) } }">
                <h1 class="text-xl md:text-2xl font-bold">{{ $product->localized('name') }}</h1>
                <p class="text-gray-500">{{ $product->category->localized('name') }}</p>

                @if ($product->variants->isEmpty())
                    <p class="mt-6 text-red-600">{{ __('Out of Stock') }}</p>
                @else
                    <p class="mt-3 md:mt-4 text-2xl font-bold" x-text="current ? current.price : ''"></p>

                    @if ($showPicker)
                        <div class="mt-4 flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('Options') }}">
                            @foreach ($product->variants as $variant)
                                <button type="button" role="radio" :aria-checked="selected === {{ $variant->id }}" @click="selected = {{ $variant->id }}; qty = 1"
                                        class="border rounded px-4 min-h-[2.75rem] text-sm {{ $variant->available_quantity <= 0 ? 'text-gray-400 line-through' : '' }}"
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

                    {{-- On tablets and up the form sits here. On phones the sticky bar below submits this same form. --}}
                    <form id="add-to-cart" method="POST" action="{{ route('cart.add') }}" class="mt-4 hidden md:flex items-center gap-3">
                        @csrf
                        <input type="hidden" name="product_variant_id" :value="selected">
                        <label class="sr-only" for="qty">{{ __('Quantity') }}</label>
                        <input id="qty" type="number" name="quantity" x-model.number="qty" min="1" :max="current ? Math.min(current.stock, 99) : 1" inputmode="numeric"
                               class="w-20 border-gray-300 rounded px-2 py-2">
                        <button type="submit" class="btn-brand disabled:opacity-40"
                                :disabled="!current || current.stock <= 0">{{ __('Add to Cart') }}</button>
                    </form>

                    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t shadow-[0_-4px_12px_rgba(0,0,0,0.08)] px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] flex items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-extrabold text-lg leading-tight truncate" x-text="current ? current.price : ''"></p>
                            <p class="text-xs truncate" :class="current && current.stock <= 0 ? 'text-red-600' : 'text-gray-500'" x-text="current ? (current.stock <= 0 ? '{{ __('Out of Stock') }}' : current.label) : ''"></p>
                        </div>
                        <div class="flex items-center border rounded-md" role="group" aria-label="{{ __('Quantity') }}">
                            <button type="button" class="touch-target text-xl" @click="qty = Math.max(1, (qty || 1) - 1)" aria-label="{{ __('Decrease quantity') }}" :disabled="qty <= 1">−</button>
                            <span class="w-6 text-center font-semibold" x-text="qty" aria-live="polite"></span>
                            <button type="button" class="touch-target text-xl" @click="qty = Math.min(current ? Math.min(current.stock, 99) : 1, (qty || 1) + 1)" aria-label="{{ __('Increase quantity') }}" :disabled="! current || qty >= Math.min(current.stock, 99)">+</button>
                        </div>
                        <button type="submit" form="add-to-cart" class="btn-brand disabled:opacity-40" :disabled="!current || current.stock <= 0">{{ __('Add to Cart') }}</button>
                    </div>
                @endif

                @if ($product->localized('short_description'))
                    <p class="mt-6 font-medium">{{ $product->localized('short_description') }}</p>
                @endif
                <p class="mt-3 text-gray-700 whitespace-pre-line">{{ $product->localized('description') ?: __('No description available.') }}</p>
                @if ($product->specs->isNotEmpty())
                    <section class="mt-6" aria-labelledby="specs-title">
                        <h2 id="specs-title" class="text-sm font-bold uppercase tracking-wide">{{ __('Specifications') }}</h2>
                        <dl class="mt-2 divide-y divide-ink/10 rounded-lg border border-ink/10 bg-white text-sm">
                            @foreach ($product->specs as $spec)
                                <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-3 px-3 py-2.5">
                                    <dt class="font-semibold text-ink/80">{{ $spec->localized('name') }}</dt>
                                    <dd>{{ $spec->localized('value') }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif
                @if ($product->dispatch_time)
                    <p class="mt-4 text-sm text-gray-500">{{ __('Dispatch time') }}: {{ $product->dispatch_time }}</p>
                @endif
            </div>
        </div>

        <div class="mt-10 md:mt-12" id="reviews">
            <div class="flex flex-wrap items-baseline justify-between gap-3 mb-4">
                <h2 class="text-xl font-semibold">{{ __('Reviews') }}
                    @if ($product->reviews_count)
                        <span class="text-base font-normal text-amber-600">★ {{ number_format($product->reviews_avg_rating, 1) }}</span>
                        <span class="text-base font-normal text-gray-500">({{ $product->reviews_count }})</span>
                    @endif
                </h2>
                <a href="{{ route('enquiries.create', ['type' => 'callback', 'product' => $product->slug]) }}" class="inline-flex items-center min-h-[2.75rem] text-sm underline">{{ __('Request a callback') }}</a>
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
                        <div class="flex gap-2 mt-2">@foreach ($review->images as $img)<a href="{{ $img->url }}" target="_blank" rel="noopener"><img src="{{ $img->url }}" alt="" loading="lazy" class="h-20 w-20 object-cover rounded"></a>@endforeach</div>
                    @endif
                </div>
            @empty
                <p class="text-gray-500">{{ __('No reviews yet. Be the first to review this product.') }}</p>
            @endforelse

            @if (session('success'))
                <div class="bg-green-100 text-green-800 px-4 py-3 rounded mt-4">{{ session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('reviews.store', $product->slug) }}" enctype="multipart/form-data" class="mt-6 max-w-xl space-y-3 w-full" x-data="{ rating: {{ (int) old('rating', 5) }} }">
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
                            <button type="button" class="touch-target" @click="rating = {{ $n }}" :class="rating >= {{ $n }} ? 'text-amber-500' : 'text-gray-300'" aria-label="{{ $n }}">★</button>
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
                <button type="submit" class="btn-brand w-full sm:w-auto">{{ __('Submit review') }}</button>
            </form>
        </div>

        @if ($related->isNotEmpty())
            <div class="mt-12">
                <h2 class="text-xl font-semibold mb-4">{{ __('Related products') }}</h2>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-store-layout>
