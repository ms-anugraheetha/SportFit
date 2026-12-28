@props(['message'])
{{-- Admin success message: a dark card that slides up from the bottom, like the shop's pop-up. Admin messages can
     be longer and carry instructions, so it stays 5 to 10 seconds depending on length, waits while the pointer or
     keyboard focus is on it, and has a close button. The thin red line shows the time left. --}}
@php($duration = min(10000, max(5000, 2000 + 60 * mb_strlen($message))))
<div x-data="{ show: false, paused: false, left: {{ $duration }}, since: 0, timer: null,
               run() { this.paused = false; this.since = Date.now(); clearTimeout(this.timer); this.timer = setTimeout(() => this.show = false, this.left) },
               pause() { if (this.paused) return; this.paused = true; clearTimeout(this.timer); this.left = Math.max(1500, this.left - (Date.now() - this.since)) } }"
     x-init="$nextTick(() => { show = true; run() })"
     class="fixed inset-x-0 bottom-[calc(1rem+env(safe-area-inset-bottom))] md:bottom-8 z-50 flex justify-center px-4 pointer-events-none"
     role="status" aria-live="polite">
    <div x-show="show" x-cloak
         @mouseenter="pause()" @mouseleave="run()" @focusin="pause()" @focusout="run()"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-6" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-6"
         class="pointer-events-auto relative flex w-full max-w-md items-center gap-3 overflow-hidden rounded-2xl bg-ink ps-4 pe-1.5 py-2.5 text-white shadow-2xl ring-1 ring-white/10">
        <span class="shrink-0 inline-flex h-9 w-9 items-center justify-center rounded-full bg-brand" aria-hidden="true"><x-icon name="check" class="w-5 h-5" /></span>
        <p class="min-w-0 flex-1 break-words py-1 text-sm font-medium leading-snug">{{ $message }}</p>
        <button type="button" @click="show = false" class="touch-target shrink-0 rounded-full text-gray-400 hover:text-white" aria-label="Close message"><x-icon name="close" class="w-4 h-4" /></button>
        <span class="toast-time absolute inset-x-0 bottom-0 h-0.5 bg-brand" style="animation-duration: {{ $duration }}ms" :style="{ animationPlayState: paused ? 'paused' : 'running' }" aria-hidden="true"></span>
    </div>
</div>
