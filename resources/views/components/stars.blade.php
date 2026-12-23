@props(['rating' => 0])
{{-- Five stars filled to the rating (decimals fill part of a star). Decorative: put the number in text next to it. --}}
@php $percent = max(0, min(100, (float) $rating / 5 * 100)); @endphp
<span {{ $attributes->merge(['class' => 'relative inline-flex text-base leading-none']) }} aria-hidden="true">
    <span class="text-gray-300 tracking-[0.1em]">★★★★★</span>
    <span class="absolute inset-y-0 start-0 overflow-hidden whitespace-nowrap text-amber-500 tracking-[0.1em]" style="width: {{ $percent }}%">★★★★★</span>
</span>
