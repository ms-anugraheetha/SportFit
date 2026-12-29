@php
    $fields = ['full_name', 'phone', 'email', 'area_id', 'block', 'street', 'building', 'landmark', 'notes', 'payment_method'];
    $checkoutConfig = \App\Support\DeliveryAddress::formConfig(old('area_id', $prefill['area_id']), $errors->getMessages(), \App\Support\DeliveryFee::isFree($subtotal)) + [
        'subtotal' => $subtotal,
        'saved' => $saved->map(fn ($a) => ['id' => $a->id] + $a->formValues())->values(),
    ];
    $otherErrors = collect($errors->getMessages())->except($fields)->flatten();
    $input = 'mt-1 w-full min-h-[2.75rem] border-gray-300 rounded focus:border-ink focus:ring-ink';
@endphp
<x-store-layout :title="__('Checkout')" :bottom-nav="false">
    <div class="max-w-5xl mx-auto px-4 py-5 md:py-8 pb-28 md:pb-8">
        <h1 class="text-xl md:text-2xl font-bold mb-4 md:mb-6">{{ __('Checkout') }}</h1>

        @if (session('error'))
            <div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="flex gap-3 rounded-xl bg-red-50 text-red-800 px-4 py-3 mb-4 text-sm" role="alert">
                <span class="shrink-0 inline-flex items-center justify-center w-5 h-5 rounded-full bg-red-600 text-white text-xs font-extrabold" aria-hidden="true">!</span>
                <div>
                    <p class="font-semibold">{{ __('Please check the highlighted fields.') }}</p>
                    @foreach ($otherErrors as $error)<p class="mt-1">{{ $error }}</p>@endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-8" novalidate
              x-data="checkout($el.dataset.config)" data-config="{{ \Illuminate\Support\Js::encode($checkoutConfig) }}"
              @submit="submit($event)" @input="recheck($event)" @focusout="blurred($event)">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
            {{-- The total on screen, so a price change in the meantime is shown to the customer before they order. --}}
            <input type="hidden" name="seen_total" :value="current ? subtotal + current.fee : ''">
            @if (count($methods) === 1)<input type="hidden" name="payment_method" value="{{ $methods[0] }}">@endif

            <div class="md:col-span-2 space-y-4">
                @if ($saved->isNotEmpty())
                    @include('checkout._saved_addresses')
                @endif

                <h2 class="font-semibold">{{ __('Contact') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @include('addresses._contact_fields')
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="email">{{ __('Email') }}</label>
                        <input id="email" name="email" type="email" required dir="ltr" autocomplete="email" maxlength="255" value="{{ old('email', $email) }}" class="{{ $input }}" :class="errors.email ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.email ? 'true' : 'false'" aria-describedby="email-error">
                        <p id="email-error" x-show="errors.email" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.email" role="alert"></span></p>
                        <p class="text-xs text-gray-500 mt-1">{{ __('We send your order confirmation and updates here.') }}</p>
                    </div>
                </div>

                <h2 class="font-semibold pt-2">{{ __('Delivery address') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @include('addresses._address_fields')
                    @if ($canSaveAddress)
                        {{-- Shown while the details typed are not one of the saved addresses. --}}
                        <div class="sm:col-span-2" x-data="{ save: {{ old('save_address') ? 'true' : 'false' }} }" x-show="! picked" @if ($saved->isNotEmpty()) x-cloak @endif>
                            <label class="inline-flex items-center gap-3 min-h-[2.75rem] cursor-pointer">
                                <input type="checkbox" name="save_address" value="1" x-model="save" :disabled="!! picked" class="w-5 h-5 rounded border-gray-300 text-ink focus:ring-ink">
                                <span class="text-sm font-medium">{{ __('Save this address to my account') }}</span>
                            </label>
                            <div x-show="save" x-cloak class="mt-1">
                                <label class="block text-sm font-medium" for="address_label">{{ __('Address label (optional)') }}</label>
                                <input id="address_label" name="address_label" maxlength="30" :disabled="!! picked || ! save" value="{{ old('address_label') }}" placeholder="{{ __('Home, Work, Gym...') }}" class="{{ $input }}">
                            </div>
                        </div>
                    @endif
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="notes">{{ __('Order notes (optional)') }}</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="mt-1 w-full border-gray-300 rounded focus:border-ink focus:ring-ink">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <h2 class="font-semibold pt-2">{{ __('Payment') }}</h2>
                @error('payment_method')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                @php
                    $labels = [
                        'cod' => [__('Cash on delivery'), __('Pay in cash when your order arrives.')],
                        'online' => [__('Pay online'), __('You will be taken to a secure payment page. We hold your items while you pay.')],
                    ];
                    $chosen = in_array(old('payment_method'), $methods, true) ? old('payment_method') : $methods[0];
                @endphp
                @foreach ($methods as $method)
                    <label class="flex gap-3 border rounded-lg p-4 bg-gray-50 cursor-pointer min-h-[3.5rem]">
                        @if (count($methods) > 1)<input type="radio" name="payment_method" value="{{ $method }}" @checked($chosen === $method) class="mt-1">@endif
                        <span>
                            <span class="block font-medium">{{ $labels[$method][0] }}</span>
                            <span class="block text-sm text-gray-600">{{ $labels[$method][1] }}</span>
                        </span>
                    </label>
                @endforeach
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
                    <span x-text="current ? current.feeText : '{{ __('Choose your area') }}'"></span>
                </div>
                <div class="border-t pt-2 flex justify-between font-bold">
                    <span>{{ __('Total') }}</span>
                    <span x-text="current ? total : ''"></span>
                </div>
                <button type="submit" class="btn-brand w-full hidden md:inline-flex disabled:opacity-50" :disabled="submitting">
                    {{ __('Place order') }}
                </button>
            </aside>

            {{-- Phones: total and Place order stay in reach at the bottom, above the home bar. --}}
            <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t shadow-[0_-4px_12px_rgba(0,0,0,0.08)] px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] flex items-center gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-xs text-gray-500">{{ __('Total') }}</p>
                    <p class="font-extrabold truncate" x-text="current ? total : '{{ \App\Support\Money::format($subtotal) }}'"></p>
                </div>
                <button type="submit" class="btn-brand disabled:opacity-50" :disabled="submitting">{{ __('Place order') }}</button>
            </div>
        </form>
    </div>
</x-store-layout>
