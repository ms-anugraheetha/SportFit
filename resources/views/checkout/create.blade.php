@php $old = fn ($key, $fallback = null) => old($key, $fallback); @endphp
<x-store-layout :title="__('Checkout')" :bottom-nav="false">
    <div class="max-w-5xl mx-auto px-4 py-5 md:py-8 pb-28 md:pb-8">
        <h1 class="text-xl md:text-2xl font-bold mb-4 md:mb-6">{{ __('Checkout') }}</h1>

        @if (session('error'))
            <div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4" role="alert">
                <ul class="list-disc ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" class="grid md:grid-cols-3 gap-6 md:gap-8"
              x-data="{ area: '{{ old('area_id', '') }}', fees: @js($areas->flatten()->mapWithKeys(fn ($a) => [$a->id => $a->fee_minor])),
                        feeText: @js($areas->flatten()->mapWithKeys(fn ($a) => [$a->id => \App\Support\Money::format($a->fee_minor)])),
                        subtotal: {{ $subtotal }}, submitting: false }"
              @submit="submitting = true">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
            @unless ($onlineEnabled)<input type="hidden" name="payment_method" value="cod">@endunless

            <div class="md:col-span-2 space-y-4">
                <h2 class="font-semibold">{{ __('Contact') }}</h2>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium" for="full_name">{{ __('Full name') }}</label>
                        <input id="full_name" name="full_name" required minlength="2" maxlength="150" autocomplete="name" value="{{ old('full_name', $last?->shipping_full_name ?? auth()->user()?->name) }}" class="mt-1 w-full border-gray-300 rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium" for="phone">{{ __('Phone') }}</label>
                        <input id="phone" name="phone" type="tel" required inputmode="tel" dir="ltr" autocomplete="tel" placeholder="5XXXXXXX" pattern="(\+?965)?[\s\-]?[2569][0-9\s\-]{6,9}" maxlength="20" title="{{ __('8 digits, for example 5551 2345') }}" value="{{ old('phone', $last?->shipping_phone ?? auth()->user()?->phone) }}" class="mt-1 w-full border-gray-300 rounded">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="email">{{ __('Email') }}</label>
                        <input id="email" name="email" type="email" required dir="ltr" autocomplete="email" maxlength="255" value="{{ old('email', $last?->email ?? auth()->user()?->email) }}" class="mt-1 w-full border-gray-300 rounded">
                        <p class="text-xs text-gray-500 mt-1">{{ __('We send your order confirmation and updates here.') }}</p>
                    </div>
                </div>

                <h2 class="font-semibold pt-2">{{ __('Delivery address') }}</h2>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="area_id">{{ __('Area') }}</label>
                        <select id="area_id" name="area_id" required x-model="area" class="mt-1 w-full border-gray-300 rounded">
                            <option value="">{{ __('Choose your area') }}</option>
                            @foreach ($areas as $governorate => $list)
                                <optgroup label="{{ $list->first()->localized('governorate') }}">
                                    @foreach ($list as $a)
                                        <option value="{{ $a->id }}" @selected(old('area_id', $last?->area_id) == $a->id)>{{ $a->localized('name') }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium" for="block">{{ __('Block') }}</label>
                        <input id="block" name="block" required maxlength="50" value="{{ old('block', $last?->shipping_block) }}" class="mt-1 w-full border-gray-300 rounded">
                    </div>
                    <div>
                        <label class="block text-sm font-medium" for="street">{{ __('Street') }}</label>
                        <input id="street" name="street" required maxlength="255" autocomplete="address-line1" value="{{ old('street', $last?->shipping_address_line_1) }}" class="mt-1 w-full border-gray-300 rounded">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="building">{{ __('House / building, floor, flat') }}</label>
                        <input id="building" name="building" required maxlength="255" autocomplete="address-line2" value="{{ old('building', $last?->shipping_address_line_2) }}" class="mt-1 w-full border-gray-300 rounded">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="landmark">{{ __('Nearby landmark (optional)') }}</label>
                        <input id="landmark" name="landmark" maxlength="255" value="{{ old('landmark', $last?->shipping_landmark) }}" class="mt-1 w-full border-gray-300 rounded">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="notes">{{ __('Order notes (optional)') }}</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="mt-1 w-full border-gray-300 rounded">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <h2 class="font-semibold pt-2">{{ __('Payment') }}</h2>
                <label class="flex gap-3 border rounded-lg p-4 bg-gray-50 cursor-pointer min-h-[3.5rem]">
                    @if ($onlineEnabled)<input type="radio" name="payment_method" value="cod" @checked(old('payment_method', 'cod') === 'cod') class="mt-1">@endif
                    <span>
                        <span class="block font-medium">{{ __('Cash on delivery') }}</span>
                        <span class="block text-sm text-gray-600">{{ __('Pay in cash when your order arrives.') }}</span>
                    </span>
                </label>
                @if ($onlineEnabled)
                    <label class="flex gap-3 border rounded-lg p-4 bg-gray-50 cursor-pointer min-h-[3.5rem]">
                        <input type="radio" name="payment_method" value="online" @checked(old('payment_method') === 'online') class="mt-1">
                        <span>
                            <span class="block font-medium">{{ __('Pay online') }}</span>
                            <span class="block text-sm text-gray-600">{{ __('You will be taken to a secure payment page. We hold your items while you pay.') }}</span>
                        </span>
                    </label>
                @endif
            </div>

            <aside class="border rounded-lg p-4 h-fit space-y-3 md:sticky md:top-20" aria-label="{{ __('Order summary') }}">
                <h2 class="font-semibold">{{ __('Order summary') }}</h2>
                @foreach ($items as $item)
                    <div class="flex justify-between gap-2 text-sm">
                        <span class="min-w-0 break-words">{{ $item->productVariant->product->localized('name') }}
                            <span class="text-gray-500">({{ $item->productVariant->label }}) × {{ $item->quantity }}</span></span>
                        <span class="whitespace-nowrap">{{ \App\Support\Money::format($item->productVariant->price_minor * $item->quantity) }}</span>
                    </div>
                @endforeach
                <div class="border-t pt-2 flex justify-between text-sm">
                    <span>{{ __('Subtotal') }}</span><span>{{ \App\Support\Money::format($subtotal) }}</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span>{{ __('Delivery') }}</span>
                    <span x-text="area ? feeText[area] : '{{ __('Choose your area') }}'"></span>
                </div>
                <div class="border-t pt-2 flex justify-between font-bold">
                    <span>{{ __('Total') }}</span>
                    <span x-text="area ? new Intl.NumberFormat('en', {minimumFractionDigits: 3, maximumFractionDigits: 3}).format((subtotal + fees[area]) / 1000) + ' KWD' : ''"></span>
                </div>
                <button type="submit" class="btn-brand w-full hidden md:inline-flex disabled:opacity-50" :disabled="submitting">
                    {{ __('Place order') }}
                </button>
            </aside>

            {{-- Phones: total and Place order stay in reach at the bottom, above the home bar. --}}
            <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t shadow-[0_-4px_12px_rgba(0,0,0,0.08)] px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] flex items-center gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-xs text-gray-500">{{ __('Total') }}</p>
                    <p class="font-extrabold truncate" x-text="area ? new Intl.NumberFormat('en', {minimumFractionDigits: 3, maximumFractionDigits: 3}).format((subtotal + fees[area]) / 1000) + ' KWD' : '{{ \App\Support\Money::format($subtotal) }}'"></p>
                </div>
                <button type="submit" class="btn-brand disabled:opacity-50" :disabled="submitting">{{ __('Place order') }}</button>
            </div>
        </form>
    </div>
</x-store-layout>
