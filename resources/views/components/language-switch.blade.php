@props(['tone' => 'light', 'compact' => false])
@php
    $route = \Illuminate\Support\Facades\Route::current();
    $inStorefront = $route && $route->getName() && str_starts_with($route->uri(), '{locale}');
    $current = app()->getLocale();
    $other = $current === 'ar' ? 'en' : 'ar';
    $name = $other === 'ar' ? 'العربية' : 'English';
    // "header" is the dark look with the red hover that the other header buttons have.
    $colours = match ($tone) {
        'header' => 'text-gray-300 hover:text-brand',
        'dark' => 'text-gray-300 hover:text-white',
        default => 'text-gray-600 hover:text-gray-900',
    };
    $border = $tone === 'light' ? 'border-gray-300' : 'border-white/20';
@endphp

@if ($inStorefront)
    <a href="{{ route($route->getName(), array_merge($route->parameters(), ['locale' => $other]), true) . (request()->getQueryString() ? '?'.request()->getQueryString() : '') }}"
       hreflang="{{ $other }}"
       lang="{{ $other }}"
       class="{{ $compact ? 'touch-target' : 'inline-flex items-center justify-center gap-1.5 rounded px-2 min-h-[2.75rem] md:min-h-0 md:py-1 border '.$border }} text-sm {{ $colours }}">
        @if ($compact)
            {{-- Phone header: the name alone, in a slim box inside a full-height touch area. --}}
            <span class="rounded border {{ $border }} px-2 py-1">{{ $name }}</span>
        @else
            <x-icon name="globe" class="w-5 h-5" />
            <span>{{ $name }}</span>
        @endif
    </a>
@endif
