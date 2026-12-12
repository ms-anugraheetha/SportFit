@props(['tone' => 'light'])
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
       class="inline-flex items-center gap-1 text-sm rounded px-2 py-1 border {{ $tone === 'dark' ? 'text-gray-300 hover:text-white border-white/20' : 'text-gray-600 hover:text-gray-900 border-gray-300' }}">
        <span aria-hidden="true">{{ $other === 'ar' ? '🇰🇼' : '🇬🇧' }}</span>
        <span>{{ $other === 'ar' ? 'العربية' : 'English' }}</span>
    </a>
@endif
