<h1 class="heading-display text-4xl md:text-6xl leading-[1.05]">{{ $banner->localized('title') ?: __('Build a stronger you') }}</h1>
@if ($banner->localized('subtitle'))
    <p class="mt-4 text-lg text-gray-300 max-w-xl">{{ $banner->localized('subtitle') }}</p>
@endif
<div class="mt-8 flex flex-wrap gap-3">
    @if ($banner->localized('button_text'))
        <a href="{{ $banner->button_url ? (str_starts_with($banner->button_url, '/') ? url('/'.app()->getLocale().$banner->button_url) : $banner->button_url) : route('products.index') }}"
           class="btn-brand">{{ $banner->localized('button_text') }}</a>
    @endif
    <a href="#categories" class="btn-outline text-white">{{ __('View categories') }}</a>
</div>
