<x-store-layout :title="$page->meta_title ?: $page->localized('title')" :flash="true">
    <div class="max-w-3xl mx-auto px-4 py-10">
        <nav class="text-xs text-gray-500 mb-4" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}" class="hover:text-brand">{{ __('Home') }}</a> / <span>{{ $page->localized('title') }}</span>
        </nav>
        <h1 class="heading-display text-3xl mb-6">{{ $page->localized('title') }}</h1>
        <div class="space-y-4 leading-relaxed text-gray-700">{!! $page->renderedContent() !!}</div>
    </div>
</x-store-layout>
