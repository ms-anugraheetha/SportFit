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
                        <button type="submit" class="bg-gray-900 text-white px-6 py-2 rounded disabled:opacity-40"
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

        @if ($product->reviews->isNotEmpty())
            <div class="mt-10">
                <h2 class="text-xl font-semibold mb-4">{{ __('Reviews') }}</h2>
                @foreach ($product->reviews as $review)
                    <div class="border-b py-3">
                        <p class="font-medium">{{ $review->rating }}/5</p>
                        <p class="text-gray-600">{{ $review->review }}</p>
                    </div>
                @endforeach
            </div>
        @endif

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
