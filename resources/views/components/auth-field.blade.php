@props(['name', 'label', 'value' => null])
{{-- Label, box and error for one text field on the account pages --}}
@php $invalid = $errors->has($name); @endphp
<div>
    <x-input-label :for="$name" :value="$label" />
    <x-text-input :id="$name" :name="$name" :value="$value" required
                  {{ $attributes->class(['auth-field mt-2', 'auth-field-error' => $invalid]) }}
                  :aria-invalid="$invalid ? 'true' : null" :aria-describedby="$invalid ? $name.'-error' : null" />
    <x-input-error :id="$name.'-error'" :messages="$errors->get($name)" class="mt-2" />
</div>
