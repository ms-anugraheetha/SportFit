<x-store-layout :flash="true">
    {{-- Hero --}}
    <section class="relative bg-ink text-white overflow-hidden">
        @if ($banner && $banner->desktop_url)
            <picture>
                @if ($banner->mobile_url)<source media="(max-width: 640px)" srcset="{{ $banner->mobile_url }}">@endif
                <img src="{{ $banner->desktop_url }}" alt="" class="absolute inset-0 w-full h-full object-cover opacity-30">
            </picture>
        @endif
        <div class="relative max-w-7xl mx-auto px-4 py-16 md:py-24 grid md:grid-cols-2 gap-10 items-center">
            <div>
                @if ($banner)
                    @include('partials.hero-text', ['banner' => $banner])
                @else
                    <h1 class="heading-display text-4xl md:text-6xl leading-[1.05]">{{ __('Build a stronger you') }}</h1>
                    <p class="mt-4 text-lg text-gray-300 max-w-xl">{{ __('Premium equipment for your home gym or your commercial facility.') }}</p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('products.index') }}" class="btn-brand">{{ __('Shop now') }}</a>
                        <a href="#categories" class="btn-outline text-white">{{ __('View categories') }}</a>
                    </div>
                @endif
            </div>
            <div class="hidden md:flex justify-center">
                <img src="{{ asset('images/sportfit-logo.svg') }}" alt="{{ config('app.name') }}" class="w-full max-w-md">
            </div>
        </div>
    </section>

    {{-- Categories --}}
    @if ($categories->isNotEmpty())
        <section id="categories" class="max-w-7xl mx-auto px-4 mt-14">
            <div class="flex items-end justify-between mb-6">
                <h2 class="heading-display text-2xl">{{ __('Shop by Category') }}</h2>
                <a href="{{ route('products.index') }}" class="text-sm font-semibold hover:text-brand">{{ __('View all categories') }} →</a>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                @foreach ($categories->take(6) as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                       class="group relative aspect-[4/3] rounded-lg bg-sand overflow-hidden flex items-end p-5 hover:shadow-lg transition">
                        @if ($category->image_url)
                            <img src="{{ $category->image_url }}" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition">
                            <span class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent"></span>
                        @endif
                        <span class="relative heading-display text-lg {{ $category->image_url ? 'text-white' : 'text-ink' }}">{{ $category->localized('name') }}</span>
                        <span class="relative ms-auto text-brand font-bold">→</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Promo banners --}}
    <section class="max-w-7xl mx-auto px-4 mt-14 grid md:grid-cols-2 gap-4">
        <div class="rounded-lg bg-ink text-white p-8 md:p-10">
            <h3 class="heading-display text-2xl">{{ __('Create your home gym') }}</h3>
            <p class="mt-3 text-gray-300 text-sm max-w-sm">{{ __('Everything you need to train at home, delivered across Kuwait.') }}</p>
            <a href="{{ route('products.index') }}" class="btn-brand mt-6">{{ __('Shop home gym') }}</a>
        </div>
        <div class="rounded-lg bg-sand p-8 md:p-10">
            <h3 class="heading-display text-2xl">{{ __('Commercial gym solutions') }}</h3>
            <p class="mt-3 text-gray-600 text-sm max-w-sm">{{ __('Equipment and advice for gyms, hotels and corporate facilities.') }}</p>
            <a href="{{ route('enquiries.create', ['type' => 'quote']) }}" class="btn-outline mt-6">{{ __('Get a quote') }}</a>
        </div>
    </section>

    {{-- Featured products with category tabs --}}
    @if ($featured->isNotEmpty())
        @php $tabs = $featured->pluck('category')->filter()->unique('id')->values(); @endphp
        <section class="max-w-7xl mx-auto px-4 mt-14" x-data="{ tab: 'all' }">
            <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
                <h2 class="heading-display text-2xl">{{ __('Featured products') }}</h2>
                <div class="flex flex-wrap gap-2 text-sm font-semibold">
                    <button type="button" @click="tab = 'all'" :class="tab === 'all' ? 'bg-ink text-white' : 'bg-sand'" class="rounded-full px-4 py-1.5">{{ __('All') }}</button>
                    @foreach ($tabs as $cat)
                        <button type="button" @click="tab = '{{ $cat->id }}'" :class="tab === '{{ $cat->id }}' ? 'bg-ink text-white' : 'bg-sand'" class="rounded-full px-4 py-1.5">{{ $cat->localized('name') }}</button>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                @foreach ($featured as $product)
                    <div x-show="tab === 'all' || tab === '{{ $product->category_id }}'">
                        <x-product-card :product="$product" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Trust row --}}
    <section class="max-w-7xl mx-auto px-4 mt-14 grid grid-cols-2 md:grid-cols-4 gap-6 border-y py-10">
        @foreach ([
            [__('Premium quality'), __('Equipment built to last, from trusted makers.')],
            [__('Fast delivery across Kuwait'), __('Delivered to your door in every area.')],
            [__('Installation support'), __('Help getting your equipment set up.')],
            [__('Expert guidance'), __('Talk to us before you buy.')],
        ] as [$head, $text])
            <div>
                <div class="w-8 h-1 bg-brand mb-3"></div>
                <h4 class="font-bold text-sm uppercase tracking-wide">{{ $head }}</h4>
                <p class="mt-1 text-sm text-gray-600">{{ $text }}</p>
            </div>
        @endforeach
    </section>

    {{-- Other product shelves --}}
    @foreach ($sections as $heading => $products)
        @if ($products->isNotEmpty())
            <section class="max-w-7xl mx-auto px-4 mt-14">
                <div class="flex items-end justify-between mb-6">
                    <h2 class="heading-display text-2xl">{{ $heading }}</h2>
                    <a href="{{ route('products.index') }}" class="text-sm font-semibold hover:text-brand">{{ __('View all') }} →</a>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
</x-store-layout>
