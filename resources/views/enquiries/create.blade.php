@php
    $heading = match ($type) {
        'callback' => __('Request a callback'),
        'quote' => __('Get a quote'),
        default => __('Contact us'),
    };
    $intro = match ($type) {
        'callback' => __('Leave your number and we will call you back.'),
        'quote' => __('Tell us about your gym or facility and what you need. We will get back to you with a quote.'),
        default => __('Questions about equipment, delivery or setting up a gym? Write to us.'),
    };
@endphp
<x-store-layout :title="$heading">
    <div class="max-w-xl mx-auto px-4 py-10">
        <h1 class="heading-display text-2xl mb-2">{{ $heading }}</h1>
        <p class="text-sm text-gray-600 mb-6">{{ $intro }}</p>

        @if (session('success'))
            <div class="bg-green-100 text-green-800 px-4 py-3 rounded mb-6" role="status">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('enquiries.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="type" value="{{ old('type', $type) }}">
            @if ($product)<input type="hidden" name="product_id" value="{{ $product->id }}"><p class="text-sm">{{ __('About') }}: <strong>{{ $product->localized('name') }}</strong></p>@endif
            <div style="display:none" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

            <div>
                <label class="block text-sm font-medium" for="name">{{ __('Full name') }}</label>
                <input id="name" name="name" required minlength="2" maxlength="150" autocomplete="name" value="{{ old('name') }}"
                       aria-describedby="name-error" class="mt-1 w-full border-gray-300 rounded focus:border-brand focus:ring-brand">
                @error('name')<p id="name-error" class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            @if ($type === 'quote')
                <div>
                    <label class="block text-sm font-medium" for="company">{{ __('Company name') }}</label>
                    <input id="company" name="company" required maxlength="150" autocomplete="organization" value="{{ old('company') }}"
                           class="mt-1 w-full border-gray-300 rounded focus:border-brand focus:ring-brand">
                    @error('company')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            @endif

            <div>
                <label class="block text-sm font-medium" for="phone">{{ __('Phone') }}</label>
                <input id="phone" name="phone" type="tel" required inputmode="tel" dir="ltr" autocomplete="tel"
                       pattern="\+?[0-9\s\-().]{7,20}" maxlength="25" value="{{ old('phone') }}"
                       class="mt-1 w-full border-gray-300 rounded focus:border-brand focus:ring-brand">
                @error('phone')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium" for="email">{{ __('Email (optional)') }}</label>
                <input id="email" name="email" type="email" dir="ltr" autocomplete="email" maxlength="255" value="{{ old('email') }}"
                       class="mt-1 w-full border-gray-300 rounded focus:border-brand focus:ring-brand">
                @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium" for="message">
                    @if ($type === 'callback'){{ __('Details (optional)') }}@elseif ($type === 'quote'){{ __('What do you need?') }}@else{{ __('Message') }}@endif
                </label>
                <textarea id="message" name="message" rows="4" maxlength="2000" @required($type !== 'callback')
                          class="mt-1 w-full border-gray-300 rounded focus:border-brand focus:ring-brand">{{ old('message') }}</textarea>
                @error('message')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-brand">{{ __('Send') }}</button>
        </form>
    </div>
</x-store-layout>
