@props(['label', 'value', 'href' => null, 'icon' => 'box', 'tone' => 'default', 'hint' => null])
@php
    $iconTone = match ($tone) { 'warn' => 'bg-amber-50 text-amber-700', 'bad' => 'bg-brand/10 text-brand-dark', default => 'bg-sand text-ink' };
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif class="adm-card p-4 flex items-start gap-3 {{ $href ? 'transition hover:border-ink/30' : '' }}">
    <span class="w-10 h-10 shrink-0 rounded-md flex items-center justify-center {{ $iconTone }}"><x-icon :name="$icon" class="w-5 h-5" /></span>
    <span class="min-w-0">
        <span class="block text-2xl font-extrabold leading-none tabular-nums">{{ $value }}</span>
        <span class="mt-1.5 block text-sm text-gray-600">{{ $label }}</span>
        @if ($hint)<span class="block text-xs text-gray-400">{{ $hint }}</span>@endif
    </span>
</{{ $tag }}>
