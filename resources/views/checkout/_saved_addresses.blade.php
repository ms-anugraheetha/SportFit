{{-- Saved addresses at checkout. Picking one fills in the form below; nothing here is submitted. --}}
<h2 id="saved-title" class="font-semibold">{{ __('Deliver to') }}</h2>
<div role="group" aria-labelledby="saved-title" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    @foreach ($saved as $address)
        <button type="button" @click="pick({{ $address->id }})" :aria-pressed="picked === {{ $address->id }} ? 'true' : 'false'"
                class="flex items-start justify-between gap-3 rounded-lg border p-4 text-start transition hover:border-ink" :class="picked === {{ $address->id }} ? 'border-ink ring-1 ring-ink bg-sand/60' : 'border-ink/20 bg-white'">
            <x-saved-address :address="$address" />
            <span class="shrink-0 grid place-items-center w-6 h-6 rounded-full bg-ink text-white" x-show="picked === {{ $address->id }}" x-cloak aria-hidden="true"><x-icon name="check" class="w-4 h-4" /></span>
        </button>
    @endforeach
    <button type="button" @click="newAddress()" :aria-pressed="picked === null ? 'true' : 'false'"
            class="flex items-center justify-center min-h-[3.5rem] rounded-lg border border-dashed p-4 text-sm font-semibold transition hover:border-ink" :class="picked === null ? 'border-ink ring-1 ring-ink bg-sand/60' : 'border-ink/30 bg-white'">
        {{ __('New address') }}
    </button>
</div>
