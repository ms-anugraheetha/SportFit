@php $tag = $tag ?? 'h2'; @endphp
<{{ $tag }} class="heading-display text-3xl sm:text-4xl md:text-6xl leading-[1.05]">{{ $banner->localized('title') ?: __('Build a stronger you') }}</{{ $tag }}>
@if ($banner->localized('subtitle'))
    <p class="mt-3 md:mt-4 text-base md:text-lg text-gray-300 line-clamp-3 md:line-clamp-none">{{ $banner->localized('subtitle') }}</p>
@endif
<div class="mt-6 md:mt-8 flex flex-wrap gap-3">
    @if ($banner->localized('button_text'))
        <a href="{{ $banner->button_url ? (str_starts_with($banner->button_url, '/') ? url('/'.app()->getLocale().$banner->button_url) : $banner->button_url) : route('products.index') }}"
           class="btn-brand">{{ $banner->localized('button_text') }}</a>
    @endif
    <a href="#categories" class="btn-outline text-white">{{ __('View categories') }}</a>
</div>
