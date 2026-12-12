<x-store-layout :title="__('Track your order')">
    <div class="max-w-md mx-auto px-4 py-10">
        <h1 class="text-2xl font-bold mb-2">{{ __('Track your order') }}</h1>
        <p class="text-sm text-gray-600 mb-6">{{ __('Enter your order number and the email you used at checkout.') }}</p>

        <form method="POST" action="{{ route('orders.lookup') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium" for="order_number">{{ __('Order number') }}</label>
                <input id="order_number" name="order_number" required dir="ltr" placeholder="SPF-XXXXXXXX" value="{{ old('order_number') }}" class="mt-1 w-full border-gray-300 rounded">
                @error('order_number')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium" for="email">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" required dir="ltr" value="{{ old('email') }}" class="mt-1 w-full border-gray-300 rounded">
                @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="bg-brand hover:bg-brand-dark font-bold text-white px-5 py-2 rounded">{{ __('Find my order') }}</button>
        </form>
    </div>
</x-store-layout>
