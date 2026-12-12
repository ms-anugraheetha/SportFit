<h1 class="text-3xl md:text-5xl font-bold">{{ $banner->localized('title') ?: config('app.name') }}</h1>
@if ($banner->localized('subtitle'))
    <p class="mt-3 text-lg text-gray-200 max-w-xl">{{ $banner->localized('subtitle') }}</p>
@endif
@if ($banner->localized('button_text'))
    <a href="{{ $banner->button_url ? (str_starts_with($banner->button_url, '/') ? url('/'.app()->getLocale().$banner->button_url) : $banner->button_url) : route('products.index') }}"
       class="inline-block mt-6 bg-white text-gray-900 px-6 py-2 rounded font-medium">{{ $banner->localized('button_text') }}</a>
@endif
