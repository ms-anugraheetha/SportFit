@props(['bottom', 'room'])
{{-- Round support button in the bottom corner. Opens a panel with the shop's contact details (WhatsApp, phone,
     email, address) and a short message form. Each detail shows only when the Owner has entered it in Settings.
     The form posts to the same place as the contact page, without leaving the page (supportMenu in app.js).
     `bottom` keeps it above whatever is fixed to the bottom of the page on phones; `room` is the matching
     panel height, so the panel stops below the header and scrolls inside when it is longer. --}}
@php
    $whatsapp = \App\Models\Setting::whatsappUrl();
    $tel = \App\Models\Setting::telUrl();
    $shop = \App\Models\Setting::shop();
    $row = 'flex items-center gap-3 min-h-[2.75rem] px-4 py-1 font-semibold';
    $field = 'mt-1 w-full rounded border-gray-300 focus:border-brand focus:ring-brand';
    $messages = [
        'required' => __('This field is required.'),
        'busy' => __('Too many messages. Please wait a minute and try again.'),
        'expired' => __('Your message was not sent. Please refresh the page and try again.'),
        'failed' => __('Your message was not sent. Please try again.'),
    ];
@endphp
<div x-data="supportMenu(@js($messages))" @click.outside="open = false" @keydown.escape.window="if (open) { open = false; $refs.toggle.focus() }"
     class="fixed end-4 md:end-8 z-30 flex flex-col items-end gap-3 print:hidden {{ $bottom }}" data-support>
    <div id="support-menu" x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="w-80 max-w-[calc(100vw-2rem)] {{ $room }} overflow-y-auto overscroll-contain rounded-2xl bg-white text-ink text-sm shadow-xl ring-1 ring-ink/10">
        <p class="px-4 pt-4 pb-2 font-extrabold text-base">{{ __('How can we help?') }}</p>
        @if ($whatsapp)
            <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="{{ $row }} hover:bg-sand">
                <svg class="w-5 h-5 shrink-0 text-[#25D366]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 0 0-8.600 15.100L2 22l5-1.300A10 10 0 1 0 12 2Zm0 18.200a8.200 8.200 0 0 1-4.200-1.150l-.3-.18-3 .78.8-2.900-.2-.3A8.200 8.200 0 1 1 12 20.200Zm4.500-6.100c-.25-.12-1.470-.72-1.700-.8-.22-.09-.39-.13-.55.12-.17.25-.64.8-.78.97-.15.16-.29.18-.54.06a6.700 6.700 0 0 1-3.350-2.930c-.25-.43.25-.4.72-1.340.08-.17.04-.31-.02-.43l-.76-1.830c-.2-.48-.4-.41-.55-.42h-.47a.9.9 0 0 0-.65.3 2.740 2.740 0 0 0-.86 2.040c0 1.200.88 2.360 1 2.520.12.17 1.730 2.640 4.190 3.700 1.560.68 2.170.73 2.950.62.47-.07 1.470-.6 1.670-1.180.21-.58.21-1.080.15-1.180-.06-.1-.23-.17-.47-.29Z"/></svg>
                {{ __('WhatsApp') }}
            </a>
        @endif
        @if ($tel)
            <a href="{{ $tel }}" class="{{ $row }} hover:bg-sand">
                <x-icon name="phone" class="w-5 h-5 shrink-0 text-brand" />
                <span>{{ __('Call us') }}<span class="block text-xs font-normal text-gray-500"><bdi dir="ltr">{{ \App\Models\Setting::get('shop_phone') }}</bdi></span></span>
            </a>
        @endif
        @if ($shop['email'])
            <a href="mailto:{{ $shop['email'] }}" class="{{ $row }} hover:bg-sand">
                <x-icon name="mail" class="w-5 h-5 shrink-0 text-brand" />
                <span class="min-w-0">{{ __('Email') }}<span class="block text-xs font-normal text-gray-500 break-all"><bdi dir="ltr">{{ $shop['email'] }}</bdi></span></span>
            </a>
        @endif
        @if ($shop['address'])
            <div class="{{ $row }}">
                <x-icon name="pin" class="w-5 h-5 shrink-0 text-brand" />
                <span class="min-w-0">{{ __('Address') }}<span class="block text-xs font-normal text-gray-500 whitespace-pre-line">{{ $shop['address'] }}</span></span>
            </div>
        @endif

        <div class="px-4 pb-4 {{ $whatsapp || $tel || $shop['email'] || $shop['address'] ? 'mt-2 border-t border-ink/10 pt-3' : '' }}">
            <form method="POST" action="{{ route('enquiries.store') }}" novalidate class="space-y-3" x-show="! sent" @submit.prevent="send($el)" @input="delete errors[$event.target.name]">
                @csrf
                <input type="hidden" name="type" value="general">
                <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                <p class="font-bold">{{ __('Send a message') }}</p>
                <div>
                    <label class="block font-medium" for="support-name">{{ __('Full name') }}</label>
                    <input id="support-name" name="name" required maxlength="150" autocomplete="name" value="{{ auth()->user()?->name }}" :aria-invalid="!! errors.name" aria-describedby="support-name-error" class="{{ $field }}">
                    <p id="support-name-error" class="mt-1 text-red-600" x-show="errors.name" x-cloak x-text="errors.name"></p>
                </div>
                <div>
                    <label class="block font-medium" for="support-phone">{{ __('Phone') }}</label>
                    <input id="support-phone" name="phone" type="tel" required inputmode="tel" dir="ltr" autocomplete="tel" maxlength="25" :aria-invalid="!! errors.phone" aria-describedby="support-phone-error" class="{{ $field }}">
                    <p id="support-phone-error" class="mt-1 text-red-600" x-show="errors.phone" x-cloak x-text="errors.phone"></p>
                </div>
                <div>
                    <label class="block font-medium" for="support-message">{{ __('Message') }}</label>
                    <textarea id="support-message" name="message" rows="3" required maxlength="2000" :aria-invalid="!! errors.message" aria-describedby="support-message-error" class="{{ $field }}"></textarea>
                    <p id="support-message-error" class="mt-1 text-red-600" x-show="errors.message" x-cloak x-text="errors.message"></p>
                </div>
                <p class="text-red-600" role="alert" x-show="problem" x-cloak x-text="problem"></p>
                <button type="submit" class="btn-brand w-full disabled:opacity-50" :disabled="sending">{{ __('Send') }}</button>
            </form>
            <div role="status">
                <p class="flex items-center gap-3 py-2 font-semibold leading-relaxed" x-show="sent" x-cloak>
                    <span class="shrink-0 inline-flex h-9 w-9 items-center justify-center rounded-full bg-brand text-white" aria-hidden="true"><x-icon name="check" class="w-5 h-5" /></span>
                    <span x-text="sent"></span>
                </p>
            </div>
        </div>
    </div>
    <button type="button" x-ref="toggle" @click="open = ! open" :aria-expanded="open" aria-expanded="false" aria-controls="support-menu" aria-label="{{ __('Support') }}"
            class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-brand text-white shadow-xl ring-2 ring-white transition hover:bg-brand-dark">
        <span x-show="! open"><x-icon name="chat" class="w-6 h-6" /></span>
        <span x-show="open" x-cloak><x-icon name="close" class="w-6 h-6" /></span>
    </button>
</div>
