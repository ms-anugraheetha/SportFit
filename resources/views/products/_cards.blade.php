@forelse ($products as $product)
    <x-product-card :product="$product" />
@empty
    <p class="col-span-full text-gray-500">{{ __('No products found.') }}</p>
@endforelse
