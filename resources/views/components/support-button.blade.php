@props(['bottom'])
{{-- Round support button in the bottom corner. Opens a small menu with two options: the contact form, and the
     shop's contact details. Both open their section of the contact page.
     `bottom` keeps it above whatever is fixed to the bottom of the page on phones. --}}
@php
    $row = 'flex items-center gap-3 min-h-[3.25rem] px-4 font-semibold hover:bg-sand';
@endphp
<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="if (open) { open = false; $refs.toggle.focus() }"
     class="fixed end-4 md:end-8 z-30 flex flex-col items-end gap-3 print:hidden {{ $bottom }}" data-support>
    <div id="support-menu" x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="w-64 rounded-2xl bg-white pb-2 text-ink text-sm shadow-xl ring-1 ring-ink/10 overflow-hidden">
        <p class="px-4 pt-4 pb-2 font-extrabold text-base">{{ __('How can we help?') }}</p>
        <a href="{{ route('enquiries.create') }}#send-message" @click="open = false" class="{{ $row }}">
            <x-icon name="chat" class="w-5 h-5 shrink-0 text-brand" />{{ __('Send a message') }}
        </a>
        <a href="{{ route('enquiries.create') }}#contact-details" @click="open = false" class="{{ $row }}">
            <x-icon name="phone" class="w-5 h-5 shrink-0 text-brand" />{{ __('Contact details') }}
        </a>
    </div>
    <button type="button" x-ref="toggle" @click="open = ! open" :aria-expanded="open" aria-expanded="false" aria-controls="support-menu" aria-label="{{ __('Support') }}"
            class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-brand text-white shadow-xl ring-2 ring-white transition hover:bg-brand-dark">
        <span x-show="! open"><x-icon name="chat" class="w-6 h-6" /></span>
        <span x-show="open" x-cloak><x-icon name="close" class="w-6 h-6" /></span>
    </button>
</div>
