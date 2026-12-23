@props(['message' => null, 'bottom' => null, 'listen' => false])
{{-- A small message that slides up from the bottom of the screen and hides itself after about a second
     (errors stay a little longer). Shows `message` on page load; with `listen` it also shows messages sent
     from JavaScript: window.dispatchEvent(new CustomEvent('toast', { detail: { message, error } })).
     Sits above the phone tab bar by default; pages with their own sticky bar pass a higher `bottom`. --}}
<div x-data="{ show: false, text: @js($message), error: false, timer: null,
               open(text, error = false) { this.text = text; this.error = error; this.show = true; clearTimeout(this.timer); this.timer = setTimeout(() => this.show = false, error ? 3500 : 1200) } }"
     x-init="text && $nextTick(() => open(text))"
     @if ($listen) @toast.window="open($event.detail.message, !! $event.detail.error)" @endif
     class="fixed inset-x-0 z-50 flex justify-center px-4 pointer-events-none {{ $bottom ?? 'bottom-[calc(4.5rem+env(safe-area-inset-bottom))] md:bottom-8' }}"
     role="status" aria-live="polite">
    <div x-show="show" x-cloak
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-6" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-6"
         class="flex items-center gap-2 max-w-md rounded-full bg-ink text-white shadow-xl ps-2 pe-4 py-2 text-sm">
        <span class="shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-full" :class="error ? 'bg-white text-ink' : 'bg-brand'" aria-hidden="true">
            <span x-show="! error" class="inline-flex"><x-icon name="check" class="w-4 h-4" /></span>
            <span x-show="error" x-cloak class="font-extrabold">!</span>
        </span>
        <span class="min-w-0 font-medium" x-text="text">{{ $message }}</span>
    </div>
</div>
