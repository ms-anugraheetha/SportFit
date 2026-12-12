<x-store-layout :title="__('My wishlist')" :flash="true">
    <div class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="heading-display text-3xl">{{ __('My wishlist') }}</h1>
        <div class="mt-8 grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 md:gap-6">
            @forelse ($products as $product)
                <x-product-card :product="$product" />
            @empty
                <div class="col-span-full text-gray-600">
                    <p>{{ __('Your wishlist is empty.') }}</p>
                    <a href="{{ route('products.index') }}" class="btn-brand mt-4">{{ __('Shop now') }}</a>
                </div>
            @endforelse
        </div>
    </div>
</x-store-layout>
