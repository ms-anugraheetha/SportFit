@props(['name', 'label', 'required' => false, 'rows' => null])
{{-- White box with the label inside: large while the box is empty, small above the text once it is used. --}}
@php
    $invalid = $errors->has($name);
    $box = 'peer block w-full !text-base rounded-lg bg-white px-4 pt-7 pb-2 placeholder-transparent scroll-mt-16 focus:border-ink focus:ring-ink '.($invalid ? 'border-brand' : 'border-ink/20');
    $attrs = $attributes->merge([
        'id' => $name, 'name' => $name, 'placeholder' => $label, 'required' => $required,
        'aria-invalid' => $invalid ? 'true' : null, 'aria-describedby' => $invalid ? $name.'-error' : null,
    ])->class($box);
@endphp
<div>
    <div class="relative">
        @if ($rows)
            <textarea rows="{{ $rows }}" {{ $attrs }}>{{ old($name) }}</textarea>
        @else
            <input value="{{ old($name) }}" {{ $attrs->class('h-16') }}>
        @endif
        <label for="{{ $name }}" class="pointer-events-none absolute start-4 top-2.5 text-xs text-gray-600 transition-all peer-placeholder-shown:top-5 peer-placeholder-shown:text-base peer-focus:top-2.5 peer-focus:text-xs">{{ $label }}@if ($required)<span aria-hidden="true"> *</span>@endif</label>
    </div>
    @error($name)<p id="{{ $name }}-error" class="mt-1.5 text-sm text-brand-dark">{{ $message }}</p>@enderror
</div>
