<x-store-layout :title="__('Your Cart')">
    <div class="max-w-4xl mx-auto px-4 py-5 md:py-8">
        <h1 class="text-xl md:text-2xl font-bold mb-4 md:mb-6">{{ __('Your Cart') }}</h1>

        @if (session('success'))
            <x-toast :message="session('success')" />
        @endif
        @if (session('error'))
            <div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4">{{ $errors->first() }}</div>
        @endif

        @forelse ($items as $item)
            @php $variant = $item->productVariant; @endphp
            <div class="border rounded-lg p-4 mb-3 grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-3 items-start {{ $item->purchasable ? '' : 'bg-gray-50' }}">
                <div class="min-w-0">
                    <p class="font-semibold break-words">{{ $variant->product->localized('name') }}</p>
                    <p class="text-sm text-gray-500">{{ $variant->label }}</p>
                    @unless ($item->purchasable)
                        <p class="text-sm text-red-600">{{ __('No longer available. Please remove it.') }}</p>
                    @elseif ($item->exceeds_stock)
                        <p class="text-sm text-amber-600">{{ __('Only :count left in stock.', ['count' => $variant->available_quantity]) }}</p>
                    @endunless
                </div>
                <p class="font-bold text-end whitespace-nowrap">{{ \App\Support\Money::format($variant->price_minor * $item->quantity) }}</p>

                <form method="POST" action="{{ route('cart.update', $item->id) }}" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <label class="sr-only" for="qty-{{ $item->id }}">{{ __('Quantity') }}</label>
                    <input id="qty-{{ $item->id }}" type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="99" inputmode="numeric"
                           class="w-20 border-gray-300 rounded px-2 py-1">
                    <button type="submit" class="min-h-[2.75rem] px-3 text-sm font-semibold text-blue-700">{{ __('Update') }}</button>
                </form>

                <form method="POST" action="{{ route('cart.remove', $item->id) }}" class="justify-self-end">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="min-h-[2.75rem] px-3 text-sm font-semibold text-red-600">{{ __('Remove') }}</button>
                </form>
            </div>
        @empty
            <p class="text-gray-500">{{ __('Your cart is empty.') }}</p>
            <a href="{{ route('products.index') }}" class="btn-brand mt-4">{{ __('Continue shopping') }}</a>
        @endforelse

        @if ($items->isNotEmpty())
            @unless ($canPay)
                <div class="mt-4 rounded-lg bg-sand p-4" role="status">
                    <p class="font-semibold">{{ __('We cannot take orders online right now. Please contact us.') }}</p>
                    <a href="{{ route('enquiries.create') }}" class="inline-flex items-center min-h-[2.75rem] font-semibold underline underline-offset-4 hover:text-brand">{{ __('Contact') }}</a>
                </div>
            @endunless
            {{-- On phones the total and checkout button stay in view above the tab bar. --}}
            <div class="mt-6 flex justify-between items-center gap-4 border-t pt-4 sticky bottom-[calc(3.5rem+env(safe-area-inset-bottom))] md:static bg-white pb-3 md:pb-0 -mx-4 px-4 md:mx-0 md:px-0 z-30 shadow-[0_-4px_12px_rgba(0,0,0,0.06)] md:shadow-none">
                <p class="text-lg md:text-xl font-bold">{{ __('Subtotal') }}: {{ \App\Support\Money::format($subtotal) }}</p>
                @if ($canCheckout && $canPay)
                    <a href="{{ route(auth()->check() ? 'checkout.create' : 'checkout.start') }}" class="btn-brand">{{ __('Checkout') }}</a>
                @else
                    <button type="button" disabled class="btn-brand opacity-40 cursor-not-allowed"
                            title="{{ $canPay ? __('Please fix the items marked above first.') : __('We cannot take orders online right now. Please contact us.') }}">{{ __('Checkout') }}</button>
                @endif
            </div>
            @if ($freeDelivery)
                <p class="mt-2 text-sm font-semibold text-green-700">{{ __('Your order has free delivery.') }}</p>
            @else
                @if ($missingForFreeDelivery)<p class="mt-2 text-sm font-semibold">{{ __('Add :amount more for free delivery.', ['amount' => \App\Support\Money::format($missingForFreeDelivery)]) }}</p>@endif
                <p class="mt-2 text-sm text-gray-500">{{ __('Delivery fees are added at checkout.') }}</p>
            @endif
        @endif
    </div>
</x-store-layout>
