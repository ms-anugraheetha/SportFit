@props(['id', 'title', 'open' => false])
{{-- One fold-out section of the contact page. A native <details>, so it also opens without JavaScript. --}}
<details id="{{ $id }}" @if ($open) open @endif data-contact-section class="group border-b-2 border-ink scroll-mt-4">
    <summary class="flex min-h-[5rem] cursor-pointer list-none items-center justify-between gap-4 py-5 md:py-7 [&::-webkit-details-marker]:hidden">
        <h2 class="heading-display text-2xl md:text-3xl">{{ $title }}</h2>
        <svg class="h-9 w-9 shrink-0" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
            <circle cx="18" cy="18" r="16.5" stroke-width="1.5"/><path d="M11 18h14"/><path d="M18 11v14" class="group-open:hidden"/>
        </svg>
    </summary>
    <div class="pb-8 md:pb-10">{{ $slot }}</div>
</details>
