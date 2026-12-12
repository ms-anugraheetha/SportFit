@props(['tone' => 'light', 'iconOnly' => false])
@php
    $route = \Illuminate\Support\Facades\Route::current();
    $inStorefront = $route && $route->getName() && str_starts_with($route->uri(), '{locale}');
    $current = app()->getLocale();
    $other = $current === 'ar' ? 'en' : 'ar';
@endphp

@if ($inStorefront)
    <a href="{{ route($route->getName(), array_merge($route->parameters(), ['locale' => $other]), true) . (request()->getQueryString() ? '?'.request()->getQueryString() : '') }}"
       hreflang="{{ $other }}"
       lang="{{ $other }}"
       @if ($iconOnly) aria-label="{{ $other === 'ar' ? 'العربية' : 'English' }}" title="{{ $other === 'ar' ? 'العربية' : 'English' }}" @endif
       class="inline-flex items-center justify-center gap-1.5 text-sm {{ $iconOnly ? 'touch-target' : 'rounded px-2 min-h-[2.75rem] md:min-h-0 md:py-1 border' }} {{ $tone === 'dark' ? 'text-gray-300 hover:text-white '.($iconOnly ? '' : 'border-white/20') : 'text-gray-600 hover:text-gray-900 '.($iconOnly ? '' : 'border-gray-300') }}">
        <x-icon name="globe" class="w-5 h-5" />
        @unless ($iconOnly)<span>{{ $other === 'ar' ? 'العربية' : 'English' }}</span>@endunless
    </a>
@endif
