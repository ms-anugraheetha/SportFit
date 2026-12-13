@props(['value' => null, 'against' => '', 'align' => 'end'])
@php($up = $value !== null && $value > 0)
@php($down = $value !== null && $value < 0)
<span class="flex items-center {{ $align === 'start' ? 'justify-start' : 'justify-end' }} gap-1 text-xs {{ $up ? 'text-green-700' : ($down ? 'text-brand-dark' : 'text-gray-500') }}">
    @if ($value === null)
        <span>No earlier figure to compare</span>
    @else
        <x-icon name="arrow" class="w-3 h-3 {{ $up ? '-rotate-90' : ($down ? 'rotate-90' : '') }}" />
        <span>{{ $up ? '+' : ($down ? '-' : '') }}{{ rtrim(rtrim(number_format(abs($value), 1), '0'), '.') }}% {{ $against }}</span>
    @endif
</span>
