@props(['name', 'label', 'autocomplete' => 'current-password', 'hint' => null, 'errorBag' => 'default'])
{{-- Password box with a show/hide button, used on the account pages (needs x-auth-layout's scripts) --}}
@php
    $bag = $errors->getBag($errorBag);
    $invalid = $bag->has($name);
    $describedBy = trim(($hint ? $name.'-hint ' : '').($invalid ? $name.'-error' : '')) ?: null;
@endphp
<div x-data="{ show: false }">
    <x-input-label :for="$name" :value="$label" />
    <div class="relative mt-2" dir="ltr">
        <x-text-input :id="$name" class="auth-field pe-12 {{ $invalid ? 'auth-field-error' : '' }}" type="password" x-bind:type="show ? 'text' : 'password'"
                      :name="$name" required :autocomplete="$autocomplete"
                      :aria-invalid="$invalid ? 'true' : null" :aria-describedby="$describedBy" />
        <button type="button" x-cloak class="touch-target absolute inset-y-0 end-1 my-auto rounded-md text-gray-500 hover:text-ink"
                @click="show = ! show" :aria-pressed="show.toString()" aria-label="{{ __('Show password') }}">
            <span x-show="! show"><x-icon name="eye" /></span>
            <span x-show="show"><x-icon name="eye-off" /></span>
        </button>
    </div>
    @if ($hint)<p id="{{ $name }}-hint" class="mt-2 text-sm text-gray-600">{{ $hint }}</p>@endif
    <x-input-error :id="$name.'-error'" :messages="$bag->get($name)" class="mt-2" />
</div>
