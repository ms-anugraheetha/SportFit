{{-- Previous / next buttons for a sideways product shelf (needs the shelf's x-data: atStart, atEnd, move). Tablet and up only; phones swipe. --}}
<div class="hidden md:flex items-center gap-2 shrink-0">
    <button type="button" @click="move(-1)" :disabled="atStart" class="inline-flex items-center justify-center w-11 h-11 rounded-full border border-ink/15 hover:bg-ink hover:text-white transition disabled:opacity-30 disabled:pointer-events-none" aria-label="{{ __('Previous') }}"><x-icon name="prev" class="w-5 h-5 rtl:rotate-180" /></button>
    <button type="button" @click="move(1)" :disabled="atEnd" class="inline-flex items-center justify-center w-11 h-11 rounded-full border border-ink/15 hover:bg-ink hover:text-white transition disabled:opacity-30 disabled:pointer-events-none" aria-label="{{ __('Next') }}"><x-icon name="next" class="w-5 h-5 rtl:rotate-180" /></button>
</div>
