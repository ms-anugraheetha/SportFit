<x-store-layout :title="__('My wishlist')" :flash="true">
    <div class="container-page py-5 md:py-8">
        <h1 class="heading-display text-2xl md:text-3xl">{{ __('My wishlist') }}</h1>
        <x-verify-email-reminder class="mt-5" />
        <div class="mt-5 md:mt-8 grid grid-cols-1 md:grid-cols-[13rem_minmax(0,1fr)] gap-5 md:gap-8 items-start">
        <div class="md:sticky md:top-24"><x-account-nav current="wishlist" /></div>
        <div class="grid grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4 md:gap-6 min-w-0" data-wishlist-list>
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
    </div>
</x-store-layout>
