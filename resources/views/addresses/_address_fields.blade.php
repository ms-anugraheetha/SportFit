{{-- Delivery area, block, street, building, landmark. Shared by checkout and the saved-address form; both use the `checkout` Alpine component. Expects $prefill and $input. --}}
<div class="sm:col-span-2">
    <label class="block text-sm font-medium" for="area-search" id="area-label">{{ __('Area') }}</label>
    <input type="hidden" name="area_id" :value="area">
    <div class="relative mt-1" @click.outside="open = false">
        <input id="area-search" x-ref="area" type="text" x-model="query" @input="typed()" @keydown="key($event)" @focus="open = !! query && ! area" @blur="leftArea()"
               autocomplete="off" autocapitalize="words" spellcheck="false"
               role="combobox" aria-autocomplete="list" aria-controls="area-options" :aria-expanded="open && query && ! area ? 'true' : 'false'"
               :aria-activedescendant="open && matches[active] ? 'area-option-' + matches[active].id : null"
               :aria-invalid="errors.area_id ? 'true' : 'false'" aria-describedby="area_id-error"
               class="w-full min-h-[2.75rem] border-gray-300 rounded focus:border-ink focus:ring-ink" :class="errors.area_id ? '!border-red-500 ring-1 ring-red-500' : ''">

        <ul id="area-options" role="listbox" aria-labelledby="area-label" x-show="open && query && ! area" x-cloak
            class="absolute z-30 mt-1 w-full overflow-hidden rounded-xl border border-ink/10 bg-white shadow-xl">
            <template x-for="(a, i) in matches" :key="a.id">
                <li :id="'area-option-' + a.id" role="option" :aria-selected="i === active ? 'true' : 'false'"
                    @mousedown.prevent @click="choose(a)" @mouseenter="active = i"
                    class="flex items-center justify-between gap-3 px-4 min-h-[2.75rem] py-2 cursor-pointer" :class="i === active ? 'bg-sand' : ''">
                    <span class="min-w-0"><span class="block font-semibold" x-text="a.name"></span><span class="block text-xs text-gray-500" x-text="a.gov"></span></span>
                    <span class="shrink-0 text-xs text-gray-500" x-text="a.feeText"></span>
                </li>
            </template>
            <li x-show="! matches.length" class="px-4 py-3 text-sm text-gray-600">{{ __('No area found. Check the spelling.') }}</li>
        </ul>
    </div>
    <p id="area_id-error" x-show="errors.area_id" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.area_id" role="alert"></span></p>
</div>
<div>
    <label class="block text-sm font-medium" for="block">{{ __('Block') }}</label>
    <input id="block" name="block" required maxlength="50" value="{{ old('block', $prefill['block']) }}" class="{{ $input }}" :class="errors.block ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.block ? 'true' : 'false'" aria-describedby="block-error">
    <p id="block-error" x-show="errors.block" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.block" role="alert"></span></p>
</div>
<div>
    <label class="block text-sm font-medium" for="street">{{ __('Street') }}</label>
    <input id="street" name="street" required maxlength="255" autocomplete="address-line1" value="{{ old('street', $prefill['street']) }}" class="{{ $input }}" :class="errors.street ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.street ? 'true' : 'false'" aria-describedby="street-error">
    <p id="street-error" x-show="errors.street" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.street" role="alert"></span></p>
</div>
<div class="sm:col-span-2">
    <label class="block text-sm font-medium" for="building">{{ __('House / building, floor, flat') }}</label>
    <input id="building" name="building" required maxlength="255" autocomplete="address-line2" value="{{ old('building', $prefill['building']) }}" class="{{ $input }}" :class="errors.building ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.building ? 'true' : 'false'" aria-describedby="building-error">
    <p id="building-error" x-show="errors.building" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.building" role="alert"></span></p>
</div>
<div class="sm:col-span-2">
    <label class="block text-sm font-medium" for="landmark">{{ __('Nearby landmark (optional)') }}</label>
    <input id="landmark" name="landmark" maxlength="255" value="{{ old('landmark', $prefill['landmark']) }}" class="{{ $input }}" :class="errors.landmark ? '!border-red-500 ring-1 ring-red-500' : ''" :aria-invalid="errors.landmark ? 'true' : 'false'" aria-describedby="landmark-error">
    <p id="landmark-error" x-show="errors.landmark" x-cloak class="mt-1.5 flex items-start gap-1.5 text-sm text-red-700"><span class="mt-0.5 shrink-0 inline-flex items-center justify-center w-4 h-4 rounded-full bg-red-600 text-white text-[10px] font-extrabold" aria-hidden="true">!</span><span x-text="errors.landmark" role="alert"></span></p>
</div>
