<x-store-layout :title="__('Your Cart')">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold mb-6">{{ __('Your Cart') }}</h1>

        @if (session('success'))
            <div class="bg-green-100 text-green-800 px-4 py-2 rounded mb-4">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4">{{ $errors->first() }}</div>
        @endif

        @forelse ($items as $item)
            @php $variant = $item->productVariant; @endphp
            <div class="border rounded p-4 flex flex-wrap justify-between items-center gap-3 mb-3 {{ $item->purchasable ? '' : 'bg-gray-50' }}">
                <div class="min-w-[10rem]">
                    <p class="font-semibold">{{ $variant->product->localized('name') }}</p>
                    <p class="text-sm text-gray-500">{{ $variant->label }}</p>
                    @unless ($item->purchasable)
                        <p class="text-sm text-red-600">{{ __('No longer available. Please remove it.') }}</p>
                    @elseif ($item->exceeds_stock)
                        <p class="text-sm text-amber-600">{{ __('Only :count left in stock.', ['count' => $variant->available_quantity]) }}</p>
                    @endunless
                </div>

                <form method="POST" action="{{ route('cart.update', $item->id) }}" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="99"
                           class="w-20 border-gray-300 rounded px-2 py-1">
                    <button type="submit" class="text-sm text-blue-600">{{ __('Update') }}</button>
                </form>

                <p class="font-bold">{{ \App\Support\Money::format($variant->price_minor * $item->quantity) }}</p>

                <form method="POST" action="{{ route('cart.remove', $item->id) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-sm text-red-600">{{ __('Remove') }}</button>
                </form>
            </div>
        @empty
            <p class="text-gray-500">{{ __('Your cart is empty.') }}</p>
            <a href="{{ route('products.index') }}" class="inline-block mt-4 bg-brand hover:bg-brand-dark font-bold text-white px-5 py-2 rounded">{{ __('Continue shopping') }}</a>
        @endforelse

        @if ($items->isNotEmpty())
            <div class="mt-6 flex flex-wrap justify-between items-center gap-4 border-t pt-4">
                <p class="text-xl font-bold">{{ __('Subtotal') }}: {{ \App\Support\Money::format($subtotal) }}</p>
                @if ($canCheckout)
                    <a href="{{ route('checkout.create') }}" class="bg-brand hover:bg-brand-dark font-bold text-white px-6 py-2 rounded">{{ __('Checkout') }}</a>
                @else
                    <button type="button" disabled class="bg-brand hover:bg-brand-dark font-bold text-white px-6 py-2 rounded opacity-40 cursor-not-allowed"
                            title="{{ __('Please fix the items marked above first.') }}">{{ __('Checkout') }}</button>
                @endif
            </div>
            <p class="mt-2 text-sm text-gray-500">{{ __('Delivery fees are added at checkout.') }}</p>
        @endif
    </div>
</x-store-layout>
