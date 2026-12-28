@php
    $heading = match ($type) {
        'callback' => __('Request a callback'),
        'quote' => __('Get a quote'),
        default => __('Contact us'),
    };
    $intro = match ($type) {
        'callback' => __('Leave your number and we will call you back.'),
        'quote' => __('Tell us about your gym or facility and what you need. We will get back to you with a quote.'),
        default => __('Questions about equipment or delivery? Write to us.'),
    };
    // Shown open: the form when the visitor came for it or has to correct it, not after it was sent.
    $openForm = ! session('success') && ($type !== 'general' || $product || $errors->any());
    $shop = \App\Models\Setting::shop();
    $tel = \App\Models\Setting::telUrl();
    $whatsapp = \App\Models\Setting::whatsappUrl();
    $hours = \App\Models\Setting::shopHours();
    $row = 'flex items-start gap-3 border-t border-ink/15 py-4';
@endphp
<x-store-layout :title="$heading" :sand="true">
    <div class="container-page py-10 md:py-16 lg:grid lg:grid-cols-12 lg:gap-12">
        <div class="lg:col-span-5">
            <h1 class="heading-display text-4xl md:text-5xl">{{ $heading }}</h1>
            <p class="mt-5 max-w-md text-balance text-base md:text-lg leading-relaxed">{{ $intro }}</p>
            @if (session('success'))
                <x-success-note class="mt-6 !bg-white">{{ session('success') }}</x-success-note>
            @endif
        </div>

        <div class="mt-8 lg:-mt-5 lg:col-span-7" x-data="contactSections">
            <x-contact-section id="send-message" :title="$type === 'general' ? __('Send a message') : __('Your details')" :open="$openForm">
                <form method="POST" action="{{ route('enquiries.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="type" value="{{ old('type', $type) }}">
                    @if ($product)<input type="hidden" name="product_id" value="{{ $product->id }}"><p class="text-sm">{{ __('About') }}: <strong>{{ $product->localized('name') }}</strong></p>@endif
                    <div style="display:none" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>

                    <x-contact-field name="name" :label="__('Full name')" required minlength="2" maxlength="150" autocomplete="name" />
                    @if ($type === 'quote')
                        <x-contact-field name="company" :label="__('Company name')" required maxlength="150" autocomplete="organization" />
                    @endif
                    <x-contact-field name="phone" :label="__('Phone')" required type="tel" inputmode="tel" dir="ltr" autocomplete="tel"
                                     pattern="\+?[0-9\s\-().]{7,20}" maxlength="25" class="rtl:text-end" />
                    <x-contact-field name="email" :label="__('Email (optional)')" type="email" dir="ltr" autocomplete="email" maxlength="255" class="rtl:text-end" />
                    <x-contact-field name="message" rows="6" maxlength="2000" :required="$type !== 'callback'"
                                     :label="match ($type) { 'callback' => __('Details (optional)'), 'quote' => __('What do you need?'), default => __('Message') }" />

                    <p class="text-sm text-gray-600">* {{ __('Required fields') }}</p>
                    <button type="submit" class="btn-brand min-w-[9rem]">{{ __('Send') }}</button>
                </form>
            </x-contact-section>

            {{-- Each line shows only when the Owner has entered it in Settings. "Contact details" in the support menu opens this section. --}}
            <x-contact-section id="contact-details" :title="__('Contact details')">
                @if ($tel)
                    <a href="{{ $tel }}" class="{{ $row }} group/row">
                        <x-icon name="phone" class="w-5 h-5 mt-0.5 shrink-0 text-brand" />
                        <span class="min-w-0"><span class="block text-sm text-gray-600">{{ __('Phone') }}</span><bdi dir="ltr" class="font-semibold break-all group-hover/row:text-brand">{{ $shop['phone'] }}</bdi></span>
                    </a>
                @endif
                @if ($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="{{ $row }} group/row">
                        <svg class="w-5 h-5 mt-0.5 shrink-0 text-[#25D366]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 0 0-8.600 15.100L2 22l5-1.300A10 10 0 1 0 12 2Zm0 18.200a8.200 8.200 0 0 1-4.200-1.150l-.3-.18-3 .78.8-2.900-.2-.3A8.200 8.200 0 1 1 12 20.200Zm4.500-6.100c-.25-.12-1.470-.72-1.700-.8-.22-.09-.39-.13-.55.12-.17.25-.64.8-.78.97-.15.16-.29.18-.54.06a6.700 6.700 0 0 1-3.350-2.930c-.25-.43.25-.4.72-1.340.08-.17.04-.31-.02-.43l-.76-1.830c-.2-.48-.4-.41-.55-.42h-.47a.9.9 0 0 0-.65.3 2.740 2.740 0 0 0-.86 2.040c0 1.200.88 2.360 1 2.520.12.17 1.730 2.640 4.190 3.700 1.560.68 2.170.73 2.950.62.47-.07 1.470-.6 1.670-1.180.21-.58.21-1.080.15-1.180-.06-.1-.23-.17-.47-.29Z"/></svg>
                        <span class="min-w-0"><span class="block text-sm text-gray-600">{{ __('WhatsApp') }}</span><bdi dir="ltr" class="font-semibold break-all group-hover/row:text-brand">{{ \App\Models\Setting::get('shop_whatsapp') }}</bdi></span>
                    </a>
                @endif
                @if ($shop['email'])
                    <a href="mailto:{{ $shop['email'] }}" class="{{ $row }} group/row">
                        <x-icon name="mail" class="w-5 h-5 mt-0.5 shrink-0 text-brand" />
                        <span class="min-w-0"><span class="block text-sm text-gray-600">{{ __('Email') }}</span><bdi dir="ltr" class="font-semibold break-all group-hover/row:text-brand">{{ $shop['email'] }}</bdi></span>
                    </a>
                @endif
                @unless ($tel || $whatsapp || $shop['email'])
                    <p>{{ __('Contact details coming soon.') }}</p>
                @endunless
            </x-contact-section>

            <x-contact-section id="find-us" :title="__('Find us')">
                @if ($shop['address'] || $hours)
                    <p class="pb-4 text-lg font-bold">{{ $shop['name'] }}</p>
                    @if ($shop['address'])
                        <div class="{{ $row }}">
                            <x-icon name="pin" class="w-5 h-5 mt-0.5 shrink-0 text-brand" />
                            <div class="min-w-0">
                                <p class="whitespace-pre-line">{{ $shop['address'] }}</p>
                                <a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($shop['address']) }}" target="_blank" rel="noopener"
                                   class="inline-flex min-h-[2.75rem] items-center font-semibold underline underline-offset-4 hover:text-brand">{{ __('Open in Google Maps') }}</a>
                            </div>
                        </div>
                    @endif
                    @if ($hours)
                        <div class="{{ $row }}">
                            <x-icon name="clock" class="w-5 h-5 mt-0.5 shrink-0 text-brand" />
                            <p class="min-w-0 whitespace-pre-line"><span class="sr-only">{{ __('Opening hours') }}: </span>{{ $hours }}</p>
                        </div>
                    @endif
                @else
                    <p>{{ __('Contact details coming soon.') }}</p>
                @endif
            </x-contact-section>
        </div>
    </div>
</x-store-layout>
