{{-- Name and phone. Shared by checkout and the saved-address form; both use the `checkout` Alpine component. Expects $prefill and $input. --}}
<div>
    <label class="block text-sm font-medium" for="full_name">{{ __('Full name') }}</label>
    <input id="full_name" name="full_name" required minlength="2" maxlength="150" autocomplete="name" value="{{ old('full_name', $prefill['full_name']) }}" class="{{ $input }}" :class="errors.full_name ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.full_name ? 'true' : 'false'" aria-describedby="full_name-error">
    <p id="full_name-error" x-show="errors.full_name" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.full_name" role="alert"></span></p>
</div>
<div>
    <label class="block text-sm font-medium" for="phone">{{ __('Phone') }}</label>
    <div dir="ltr" class="mt-1 flex items-stretch rounded border border-gray-300 bg-white focus-within:border-ink focus-within:ring-1 focus-within:ring-ink" :class="errors.phone ? '!border-red-500 ring-1 ring-red-500' : ''">
        <span class="flex items-center ps-3 pe-2 text-sm font-semibold text-gray-600 border-e border-gray-200" aria-hidden="true">+965</span>
        <input id="phone" name="phone" type="tel" required inputmode="numeric" autocomplete="tel-national" pattern="[2569][0-9]{7}" @input="$el.value = phoneDigits($el.value)" value="{{ old('phone', $prefill['phone']) }}"
               class="min-w-0 flex-1 min-h-[2.75rem] border-0 rounded-e bg-transparent focus:ring-0" :aria-invalid="errors.phone ? 'true' : 'false'" aria-describedby="phone-error phone-hint">
    </div>
    <p id="phone-hint" x-show="! errors.phone" class="text-xs text-gray-500 mt-1">{{ __('8 digits, for example 5551 2345') }}</p>
    <p id="phone-error" x-show="errors.phone" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.phone" role="alert"></span></p>
</div>
