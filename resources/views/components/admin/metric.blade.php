@props(['label', 'value', 'change' => null, 'against' => null, 'hint' => null, 'href' => null, 'compare' => true])
@php
    $tag = $href ? 'a' : 'div';
    $up = $change !== null && $change > 0;
    $down = $change !== null && $change < 0;
    $words = $change === null ? '' : ($up ? 'up' : ($down ? 'down' : 'unchanged')).' '.rtrim(rtrim(number_format(abs($change), 1), '0'), '.').'% '.$against;
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif class="adm-card flex min-h-[7.75rem] flex-col p-4 shadow-sm {{ $href ? 'transition hover:border-ink/30' : '' }}">
    <span class="block text-sm text-gray-600">{{ $label }}</span>
    <span class="mt-1 block text-2xl font-extrabold leading-tight tabular-nums">{{ $value }}</span>
    @if ($compare)
        <span class="mt-auto pt-2 flex items-center gap-1 text-xs {{ $up ? 'text-green-700' : ($down ? 'text-brand-dark' : 'text-gray-500') }}">
            @if ($change === null)
                <span>No earlier figure to compare</span>
            @else
                <x-icon name="arrow" class="w-3 h-3 {{ $up ? '-rotate-90' : ($down ? 'rotate-90' : '') }}" />
                <span aria-hidden="true">{{ $up ? '+' : ($down ? '-' : '') }}{{ rtrim(rtrim(number_format(abs($change), 1), '0'), '.') }}% {{ $against }}</span>
                <span class="sr-only">{{ ucfirst($words) }}</span>
            @endif
        </span>
    @endif
    @if ($hint)<span class="mt-0.5 block text-xs text-gray-400">{{ $hint }}</span>@endif
</{{ $tag }}>
