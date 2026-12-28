@props(['bottom'])
{{-- Round support button in the bottom corner. Dims the page and opens a dark panel with two tabs: the shop's
     contact details (each shows only when the Owner has entered it in Settings), and a way to the contact form.
     A native <dialog>: the browser keeps the keyboard inside it, closes it on Escape and returns to the button.
     `bottom` keeps the button above whatever is fixed to the bottom of the page on phones. --}}
@php
    $shop = \App\Models\Setting::shop();
    $tel = \App\Models\Setting::telUrl();
    $whatsapp = \App\Models\Setting::whatsappUrl();
    $hasDetails = $tel || $whatsapp || $shop['email'];
    $tabs = ['details' => __('Contact details'), 'message' => __('Send a message')];
    $row = 'flex min-h-[3.5rem] items-center gap-3 rounded-lg bg-white/10 px-4 py-2 transition hover:bg-white/20';
@endphp
<div x-data="supportPanel('{{ $hasDetails ? 'details' : 'message' }}')" class="print:hidden" data-support>
    <button type="button" @click="show()" aria-haspopup="dialog" :class="open && 'opacity-0'" aria-label="{{ __('Support') }}"
            class="fixed end-4 md:end-8 z-30 inline-flex h-14 w-14 items-center justify-center rounded-full bg-brand text-white shadow-xl ring-2 ring-white transition hover:bg-brand-dark {{ $bottom }}">
        <x-icon name="headset" class="w-7 h-7" />
    </button>

    <dialog x-ref="panel" id="support-panel" aria-label="{{ __('Support') }}" @click.self="$refs.panel.close()" @close="closed()"
            class="m-0 w-auto max-w-none max-h-[calc(100svh-6rem)] top-auto start-4 end-4 bottom-[calc(4.5rem+env(safe-area-inset-bottom))] overflow-y-auto overscroll-contain bg-transparent p-0 text-white backdrop:bg-ink/85 md:start-auto md:end-8 md:bottom-8 md:w-[25rem]">
        <div class="flex justify-end">
            <button type="button" @click="$refs.panel.close()" class="touch-target gap-2 px-3 text-sm font-bold uppercase tracking-wide">
                <x-icon name="close" class="w-5 h-5" />{{ __('Close') }}
            </button>
        </div>

        <div class="rounded-2xl bg-ink p-5 ring-1 ring-inset ring-white/15 md:p-6">
            <div role="tablist" aria-label="{{ __('Support') }}" class="grid grid-cols-2 gap-1 rounded-xl bg-white/10 p-1" @keydown="arrows($event)">
                @foreach ($tabs as $key => $label)
                    <button type="button" role="tab" id="support-tab-{{ $key }}" data-tab="{{ $key }}" aria-controls="support-{{ $key }}" @click="tab = '{{ $key }}'"
                            :aria-selected="tab === '{{ $key }}'" :tabindex="tab === '{{ $key }}' ? 0 : -1" :class="tab === '{{ $key }}' ? 'bg-white text-ink' : 'text-gray-300 hover:text-white'"
                            class="min-h-[2.75rem] rounded-lg px-2 text-sm font-semibold transition-colors">{{ $label }}</button>
                @endforeach
            </div>

            {{-- Both tabs share one grid cell, so the panel keeps its height and the tabs stay under the thumb. --}}
            <div class="mt-5 grid">
                <div role="tabpanel" id="support-details" aria-labelledby="support-tab-details" class="col-start-1 row-start-1 space-y-2" :class="tab === 'details' || 'invisible'">
                    @if ($tel)
                        <a href="{{ $tel }}" class="{{ $row }}">
                            <x-icon name="phone" class="w-5 h-5 shrink-0" />
                            <span class="min-w-0"><span class="block text-xs text-gray-300">{{ __('Phone') }}</span><bdi dir="ltr" class="font-semibold break-words">{{ $shop['phone'] }}</bdi></span>
                        </a>
                    @endif
                    @if ($whatsapp)
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="{{ $row }}">
                            <svg class="w-5 h-5 shrink-0 text-[#25D366]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 0 0-8.600 15.100L2 22l5-1.300A10 10 0 1 0 12 2Zm0 18.200a8.200 8.200 0 0 1-4.200-1.150l-.3-.18-3 .78.8-2.900-.2-.3A8.200 8.200 0 1 1 12 20.200Zm4.500-6.100c-.25-.12-1.470-.72-1.700-.8-.22-.09-.39-.13-.55.12-.17.25-.64.8-.78.97-.15.16-.29.18-.54.06a6.700 6.700 0 0 1-3.350-2.930c-.25-.43.25-.4.72-1.340.08-.17.04-.31-.02-.43l-.76-1.830c-.2-.48-.4-.41-.55-.42h-.47a.9.9 0 0 0-.65.3 2.740 2.740 0 0 0-.86 2.040c0 1.200.88 2.360 1 2.520.12.17 1.730 2.640 4.190 3.700 1.560.68 2.170.73 2.950.62.47-.07 1.470-.6 1.670-1.180.21-.58.21-1.080.15-1.180-.06-.1-.23-.17-.47-.29Z"/></svg>
                            <span class="min-w-0"><span class="block text-xs text-gray-300">{{ __('WhatsApp') }}</span><bdi dir="ltr" class="font-semibold break-words">{{ \App\Models\Setting::get('shop_whatsapp') }}</bdi></span>
                        </a>
                    @endif
                    @if ($shop['email'])
                        <a href="mailto:{{ $shop['email'] }}" class="{{ $row }}">
                            <x-icon name="mail" class="w-5 h-5 shrink-0" />
                            <span class="min-w-0"><span class="block text-xs text-gray-300">{{ __('Email') }}</span><bdi dir="ltr" class="font-semibold break-all">{{ $shop['email'] }}</bdi></span>
                        </a>
                    @endif
                    @unless ($hasDetails)
                        <p class="text-gray-300">{{ __('Contact details coming soon.') }}</p>
                    @endunless
                </div>

                <div role="tabpanel" id="support-message" aria-labelledby="support-tab-message" class="col-start-1 row-start-1 flex flex-col justify-between gap-5" :class="tab === 'message' || 'invisible'">
                    <p class="leading-relaxed text-gray-300">{{ __('Questions about equipment or delivery? Write to us.') }}</p>
                    <a href="{{ route('enquiries.create') }}#send-message" @click="$refs.panel.close()" class="btn-brand w-full">{{ __('Continue') }}</a>
                </div>
            </div>
        </div>
    </dialog>
</div>
