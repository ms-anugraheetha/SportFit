@props(['bottom'])
{{-- Round support button in the bottom corner. Opens a small menu: the shop's contact details and a
     link to the contact form. Each detail shows only when the Owner has entered it in Settings.
     `bottom` keeps it above whatever is fixed to the bottom of the page on phones. --}}
@php
    $whatsapp = \App\Models\Setting::whatsappUrl();
    $tel = \App\Models\Setting::telUrl();
    $shop = \App\Models\Setting::shop();
    $row = 'flex items-center gap-3 min-h-[2.75rem] px-4 py-1 font-semibold';
@endphp
<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="if (open) { open = false; $refs.toggle.focus() }"
     class="fixed end-4 md:end-8 z-30 flex flex-col items-end gap-3 print:hidden {{ $bottom }}" data-support>
    <div id="support-menu" x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="w-64 rounded-2xl bg-white pb-2 text-ink text-sm shadow-xl ring-1 ring-ink/10 overflow-hidden">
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
                <span class="min-w-0">{{ __('Address') }}<span class="block text-xs font-normal text-gray-500">{{ $shop['address'] }}</span></span>
            </div>
        @endif
        <a href="{{ route('enquiries.create') }}" class="{{ $row }} hover:bg-sand">
            <x-icon name="chat" class="w-5 h-5 shrink-0 text-brand" />{{ __('Send a message') }}
        </a>
    </div>
    <button type="button" x-ref="toggle" @click="open = ! open" :aria-expanded="open" aria-expanded="false" aria-controls="support-menu" aria-label="{{ __('Support') }}"
            class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-brand text-white shadow-xl ring-2 ring-white transition hover:bg-brand-dark">
        <span x-show="! open"><x-icon name="chat" class="w-6 h-6" /></span>
        <span x-show="open" x-cloak><x-icon name="close" class="w-6 h-6" /></span>
    </button>
</div>
