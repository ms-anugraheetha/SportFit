<x-guest-layout>
    <div class="text-center py-6">
        <h1 class="text-2xl font-bold">{{ config('app.name') }}</h1>
        <p class="mt-2 text-gray-600">{{ __('Premium fitness equipment') }}</p>
        <a href="{{ route('products.index') }}" class="inline-block mt-6 bg-gray-800 text-white px-5 py-2 rounded">
            {{ __('Shop now') }}
        </a>
    </div>
</x-guest-layout>
