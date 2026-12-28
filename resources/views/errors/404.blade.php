@if (request()->is('admin', 'admin/*'))
    <x-error-page title="Page not found" message="This page doesn't exist, or the item was deleted." />
@else
    <x-store-layout :title="__('Page not found')" :index="false">
        <div class="container-page py-12 md:py-20 text-center">
            <h1 class="heading-display text-2xl md:text-3xl">{{ __('Page not found') }}</h1>
            <p class="mt-4 mx-auto max-w-md text-gray-600">{{ __("We can't find that page. It may have moved, or the product is no longer sold.") }}</p>
            <form method="GET" action="{{ route('products.index') }}" role="search" class="mt-6 mx-auto max-w-md flex gap-2">
                <input type="search" name="search" placeholder="{{ __('Search products') }}" aria-label="{{ __('Search products') }}" maxlength="100" enterkeyhint="search" class="flex-1 min-w-0 rounded-md border-gray-300 focus:border-brand focus:ring-brand">
                <button class="btn-brand">{{ __('Search') }}</button>
            </form>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ route('products.index') }}" class="btn-outline">{{ __('Go to the shop') }}</a>
                <a href="{{ route('home') }}" class="btn-outline">{{ __('Back to home') }}</a>
            </div>
        </div>
    </x-store-layout>
@endif
