{{-- The shop's WhatsApp, phone, email and address. Each shows only when the Owner has entered it in Settings. --}}
@php
    $whatsapp = \App\Models\Setting::whatsappUrl();
    $tel = \App\Models\Setting::telUrl();
    $shop = \App\Models\Setting::shop();
    $row = 'flex items-center gap-3 min-h-[2.75rem] py-1 font-semibold';
@endphp
<section id="contact-details" {{ $attributes->class('scroll-mt-24 rounded-2xl bg-sand p-4 text-sm') }} aria-labelledby="contact-details-title">
    <h2 id="contact-details-title" class="mb-1 text-base font-extrabold">{{ __('Contact details') }}</h2>
    @if ($whatsapp)
        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="{{ $row }} hover:text-brand">
            <svg class="w-5 h-5 shrink-0 text-[#25D366]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 0 0-8.600 15.100L2 22l5-1.300A10 10 0 1 0 12 2Zm0 18.200a8.200 8.200 0 0 1-4.200-1.150l-.3-.18-3 .78.8-2.900-.2-.3A8.200 8.200 0 1 1 12 20.200Zm4.500-6.100c-.25-.12-1.470-.72-1.700-.8-.22-.09-.39-.13-.55.12-.17.25-.64.8-.78.97-.15.16-.29.18-.54.06a6.700 6.700 0 0 1-3.350-2.930c-.25-.43.25-.4.72-1.340.08-.17.04-.31-.02-.43l-.76-1.830c-.2-.48-.4-.41-.55-.42h-.47a.9.9 0 0 0-.65.3 2.740 2.740 0 0 0-.86 2.040c0 1.200.88 2.360 1 2.520.12.17 1.730 2.640 4.190 3.700 1.560.68 2.170.73 2.950.62.47-.07 1.470-.6 1.670-1.180.21-.58.21-1.080.15-1.180-.06-.1-.23-.17-.47-.29Z"/></svg>
            {{ __('WhatsApp') }}
        </a>
    @endif
    @if ($tel)
        <a href="{{ $tel }}" class="{{ $row }} hover:text-brand">
            <x-icon name="phone" class="w-5 h-5 shrink-0 text-brand" />
            <span>{{ __('Call us') }}<span class="block text-xs font-normal text-gray-500"><bdi dir="ltr">{{ \App\Models\Setting::get('shop_phone') }}</bdi></span></span>
        </a>
    @endif
    @if ($shop['email'])
        <a href="mailto:{{ $shop['email'] }}" class="{{ $row }} hover:text-brand">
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
    @unless ($whatsapp || $tel || $shop['email'] || $shop['address'])
        <p class="text-gray-600">{{ __('Contact details coming soon.') }}</p>
    @endunless
</section>
