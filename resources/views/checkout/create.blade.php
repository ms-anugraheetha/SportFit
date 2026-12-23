@php
    $fields = ['full_name', 'phone', 'email', 'area_id', 'block', 'street', 'building', 'landmark', 'notes', 'payment_method'];
    $areaList = $areas->flatten()->map(fn ($a) => [
        'id' => $a->id,
        'name' => $a->localized('name'),
        'alt' => app()->getLocale() === 'ar' ? $a->name : ($a->name_ar ?: $a->name),
        'gov' => $a->localized('governorate'),
        'fee' => $a->fee_minor,
        'feeText' => \App\Support\Money::format($a->fee_minor),
    ])->values();
    $checkoutConfig = [
        'areas' => $areaList,
        'area' => old('area_id', $last?->area_id),
        'subtotal' => $subtotal,
        'errors' => (object) collect($errors->getMessages())->only($fields)->map(fn ($m) => $m[0])->all(),
        'messages' => [
            'required' => __('This field is required.'),
            'email' => __('Enter a valid email address.'),
            'phone' => __('Enter an 8-digit Kuwait number starting with 2, 5, 6 or 9.'),
            'format' => __('Please check this field.'),
            'short' => __('This is too short.'),
            'area' => __('Choose your area from the suggestions.'),
        ],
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
              x-data="checkout(@js($checkoutConfig))"
              @submit="submit($event)" @input="recheck($event)" @focusout="blurred($event)">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
            @unless ($onlineEnabled)<input type="hidden" name="payment_method" value="cod">@endunless

            <div class="md:col-span-2 space-y-4">
                <h2 class="font-semibold">{{ __('Contact') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium" for="full_name">{{ __('Full name') }}</label>
                        <input id="full_name" name="full_name" required minlength="2" maxlength="150" autocomplete="name" value="{{ old('full_name', $last?->shipping_full_name ?? auth()->user()?->name) }}" class="{{ $input }}" :class="errors.full_name ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.full_name ? 'true' : 'false'" aria-describedby="full_name-error">
                        <p id="full_name-error" x-show="errors.full_name" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.full_name" role="alert"></span></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium" for="phone">{{ __('Phone') }}</label>
                        <div dir="ltr" class="mt-1 flex items-stretch rounded border border-gray-300 bg-white focus-within:border-ink focus-within:ring-1 focus-within:ring-ink" :class="errors.phone ? '!border-red-500 ring-1 ring-red-500' : ''">
                            <span class="flex items-center ps-3 pe-2 text-sm font-semibold text-gray-600 border-e border-gray-200" aria-hidden="true">+965</span>
                            <input id="phone" name="phone" type="tel" required inputmode="numeric" autocomplete="tel-national" pattern="[2569][0-9]{7}" @input="$el.value = phoneDigits($el.value)" value="{{ old('phone', $last?->shipping_phone ?? auth()->user()?->phone) }}"
                                   class="min-w-0 flex-1 min-h-[2.75rem] border-0 rounded-e bg-transparent focus:ring-0" :aria-invalid="errors.phone ? 'true' : 'false'" aria-describedby="phone-error phone-hint">
                        </div>
                        <p id="phone-hint" x-show="! errors.phone" class="text-xs text-gray-500 mt-1">{{ __('8 digits, for example 5551 2345') }}</p>
                        <p id="phone-error" x-show="errors.phone" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.phone" role="alert"></span></p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="email">{{ __('Email') }}</label>
                        <input id="email" name="email" type="email" required dir="ltr" autocomplete="email" maxlength="255" value="{{ old('email', $last?->email ?? auth()->user()?->email) }}" class="{{ $input }}" :class="errors.email ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.email ? 'true' : 'false'" aria-describedby="email-error">
                        <p id="email-error" x-show="errors.email" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.email" role="alert"></span></p>
                        <p class="text-xs text-gray-500 mt-1">{{ __('We send your order confirmation and updates here.') }}</p>
                    </div>
                </div>

                <h2 class="font-semibold pt-2">{{ __('Delivery address') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="area-search" id="area-label">{{ __('Area') }}</label>
                        <input type="hidden" name="area_id" :value="area">
                        <div class="relative mt-1" @click.outside="open = false">
                            <input id="area-search" x-ref="area" type="text" x-model="query" @input="typed()" @keydown="key($event)" @focus="open = !! query && ! area" @blur="leftArea()"
                                   autocomplete="off" autocapitalize="words" spellcheck="false"
                                   role="combobox" aria-autocomplete="list" aria-controls="area-options" :aria-expanded="open && query && ! area ? 'true' : 'false'"
                                   :aria-activedescendant="open && matches[active] ? 'area-option-' + matches[active].id : null"
                                   :aria-invalid="errors.area_id ? 'true' : 'false'" aria-describedby="area_id-error"
                                   class="w-full min-h-[2.75rem] border-gray-300 rounded focus:border-ink focus:ring-ink" :class="errors.area_id ? '!border-red-500 ring-1 ring-red-500' : ''">

                            <ul id="area-options" role="listbox" aria-labelledby="area-label" x-show="open && query && ! area" x-cloak
                                class="absolute z-30 mt-1 w-full overflow-hidden rounded-xl border border-ink/10 bg-white shadow-xl">
                                <template x-for="(a, i) in matches" :key="a.id">
                                    <li :id="'area-option-' + a.id" role="option" :aria-selected="i === active ? 'true' : 'false'"
                                        @mousedown.prevent @click="choose(a)" @mouseenter="active = i"
                                        class="flex items-center justify-between gap-3 px-4 min-h-[2.75rem] py-2 cursor-pointer" :class="i === active ? 'bg-sand' : ''">
                                        <span class="min-w-0"><span class="block font-semibold" x-text="a.name"></span><span class="block text-xs text-gray-500" x-text="a.gov"></span></span>
                                        <span class="shrink-0 text-xs text-gray-500" x-text="a.feeText"></span>
                                    </li>
                                </template>
                                <li x-show="! matches.length" class="px-4 py-3 text-sm text-gray-600">{{ __('No area found. Check the spelling.') }}</li>
                            </ul>
                        </div>
                        <p id="area_id-error" x-show="errors.area_id" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.area_id" role="alert"></span></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium" for="block">{{ __('Block') }}</label>
                        <input id="block" name="block" required maxlength="50" value="{{ old('block', $last?->shipping_block) }}" class="{{ $input }}" :class="errors.block ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.block ? 'true' : 'false'" aria-describedby="block-error">
                        <p id="block-error" x-show="errors.block" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.block" role="alert"></span></p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium" for="street">{{ __('Street') }}</label>
                        <input id="street" name="street" required maxlength="255" autocomplete="address-line1" value="{{ old('street', $last?->shipping_address_line_1) }}" class="{{ $input }}" :class="errors.street ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.street ? 'true' : 'false'" aria-describedby="street-error">
                        <p id="street-error" x-show="errors.street" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.street" role="alert"></span></p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="building">{{ __('House / building, floor, flat') }}</label>
                        <input id="building" name="building" required maxlength="255" autocomplete="address-line2" value="{{ old('building', $last?->shipping_address_line_2) }}" class="{{ $input }}" :class="errors.building ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.building ? 'true' : 'false'" aria-describedby="building-error">
                        <p id="building-error" x-show="errors.building" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.building" role="alert"></span></p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="landmark">{{ __('Nearby landmark (optional)') }}</label>
                        <input id="landmark" name="landmark" maxlength="255" value="{{ old('landmark', $last?->shipping_landmark) }}" class="{{ $input }}" :class="errors.landmark ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.landmark ? 'true' : 'false'" aria-describedby="landmark-error">
                        <p id="landmark-error" x-show="errors.landmark" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.landmark" role="alert"></span></p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="notes">{{ __('Order notes (optional)') }}</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="mt-1 w-full border-gray-300 rounded focus:border-ink focus:ring-ink">{{ old('notes') }}</textarea>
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
