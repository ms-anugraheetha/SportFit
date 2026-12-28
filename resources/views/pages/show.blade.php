@php
    // The search title and description are English; Arabic pages use the Arabic title and text.
    $english = app()->getLocale() === 'en';
    $pageTitle = $english && $page->meta_title ? $page->meta_title : $page->localized('title');
    $pageDescription = $english && $page->meta_description ? $page->meta_description : $page->localized('content');
@endphp
<x-store-layout :title="$pageTitle" :description="$pageDescription" :flash="true">
    <div class="max-w-3xl mx-auto px-4 py-6 md:py-10">
        <nav class="text-xs text-gray-500 mb-4" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}" class="hover:text-brand">{{ __('Home') }}</a> / <span>{{ $page->localized('title') }}</span>
        </nav>
        <h1 class="heading-display text-2xl md:text-3xl mb-4 md:mb-6">{{ $page->localized('title') }}</h1>
        <div class="space-y-4 leading-relaxed text-gray-700">{!! $page->renderedContent() !!}</div>
    </div>
</x-store-layout>
