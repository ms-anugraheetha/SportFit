{{-- Success message that stays on the page (forms and account pages): sand panel with the red check mark. --}}
<div {{ $attributes->class('flex items-center gap-3 rounded-2xl bg-sand p-4 text-ink') }} role="status">
    <span class="shrink-0 inline-flex h-9 w-9 items-center justify-center rounded-full bg-brand text-white" aria-hidden="true"><x-icon name="check" class="w-5 h-5" /></span>
    <p class="min-w-0 text-sm font-semibold leading-relaxed">{{ $slot }}</p>
</div>
