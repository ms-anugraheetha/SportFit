<x-store-layout :title="__('Contact us')">
    <div class="max-w-xl mx-auto px-4 py-10">
        <h1 class="text-2xl font-bold mb-2">{{ $type === 'callback' ? __('Request a callback') : __('Contact us') }}</h1>
        <p class="text-sm text-gray-600 mb-6">
            {{ $type === 'callback' ? __('Leave your number and we will call you back.') : __('Questions about equipment, delivery or setting up a gym? Write to us.') }}
        </p>

        @if (session('success'))
            <div class="bg-green-100 text-green-800 px-4 py-3 rounded mb-6">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('enquiries.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="type" value="{{ old('type', $type) }}">
            @if ($product)<input type="hidden" name="product_id" value="{{ $product->id }}"><p class="text-sm">{{ __('About') }}: <strong>{{ $product->localized('name') }}</strong></p>@endif
            <div style="display:none" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

            <div>
                <label class="block text-sm font-medium" for="name">{{ __('Full name') }}</label>
                <input id="name" name="name" required value="{{ old('name') }}" class="mt-1 w-full border-gray-300 rounded">
                @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium" for="phone">{{ __('Phone') }}</label>
                <input id="phone" name="phone" required inputmode="tel" dir="ltr" value="{{ old('phone') }}" class="mt-1 w-full border-gray-300 rounded">
                @error('phone')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium" for="email">{{ __('Email (optional)') }}</label>
                <input id="email" name="email" type="email" dir="ltr" value="{{ old('email') }}" class="mt-1 w-full border-gray-300 rounded">
                @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium" for="message">{{ $type === 'callback' ? __('Details (optional)') : __('Message') }}</label>
                <textarea id="message" name="message" rows="4" class="mt-1 w-full border-gray-300 rounded">{{ old('message') }}</textarea>
                @error('message')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="bg-gray-900 text-white px-5 py-2 rounded">{{ __('Send') }}</button>
        </form>
    </div>
</x-store-layout>
