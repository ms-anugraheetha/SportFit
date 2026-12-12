<x-store-layout :flash="true">
    {{-- Hero: one banner. Its picture (or the stock gym photo) is the background; see partials/hero-media to switch to video. --}}
    @php $slides = $banners->isNotEmpty() ? $banners : collect([null]); @endphp
    <section class="relative bg-ink text-white overflow-hidden h-[min(34rem,calc(100svh-7.5rem))] min-h-[25rem] md:h-[32rem] lg:h-[38rem]"
             aria-roledescription="carousel" aria-label="{{ __('Featured') }}"
             x-data="heroCarousel({{ $slides->count() }})"
             @mouseenter="setHover(true)" @mouseleave="setHover(false)"
             @focusin="setHover(true)" @focusout="setHover(false)"
             @keydown.left.prevent="rtl ? next() : prev()" @keydown.right.prevent="rtl ? prev() : next()"
             @touchstart.passive="swipeStart($event)" @touchend.passive="swipeEnd($event)">
        <div x-ref="slides" class="absolute inset-0">
            @foreach ($slides as $i => $slide)
                <div class="hero-slide {{ $i === 0 ? 'is-active' : '' }}" :class="{ 'is-active': active === {{ $i }} }"
                     role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} / {{ $slides->count() }}" :aria-hidden="active !== {{ $i }}"
                     :inert="active !== {{ $i }}">
                    @include('partials.hero-media', ['slide' => $slide, 'first' => $i === 0, 'index' => $i, 'total' => $slides->count()])
                    <div class="absolute inset-0 bg-gradient-to-t from-ink via-ink/55 to-ink/20 md:bg-gradient-to-r md:from-ink/95 md:via-ink/55 md:to-ink/10"></div>

                    <div class="relative h-full max-w-7xl mx-auto px-4 flex items-end md:items-center pb-16 md:pb-0">
                        <div class="max-w-xl">
                            @if ($slide)
                                @if ($i === 0) @include('partials.hero-text', ['banner' => $slide, 'tag' => 'h1']) @else @include('partials.hero-text', ['banner' => $slide, 'tag' => 'h2']) @endif
                            @else
                                <h1 class="heading-display text-3xl sm:text-4xl md:text-6xl leading-[1.05]">{{ __('Build a stronger you') }}</h1>
                                <p class="mt-3 md:mt-4 text-base md:text-lg text-gray-300">{{ __('Premium equipment for your home gym or your commercial facility.') }}</p>
                                <div class="mt-6 md:mt-8 flex flex-wrap gap-3">
                                    <a href="{{ route('products.index') }}" class="btn-brand">{{ __('Shop now') }}</a>
                                    <a href="#categories" class="btn-outline text-white">{{ __('View categories') }}</a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($slides->count() > 1)
            <div class="absolute bottom-0 inset-x-0 z-20 pb-3 md:pb-5">
                <div class="max-w-7xl mx-auto px-4 flex items-center justify-between gap-3">
                    <div class="flex items-center" role="group" aria-label="{{ __('Choose slide') }}">
                        @foreach ($slides as $i => $slide)
                            <button type="button" @click="go({{ $i }})" class="touch-target group" :aria-current="active === {{ $i }}" aria-label="{{ __('Slide :n', ['n' => $i + 1]) }}">
                                <span class="block h-1.5 rounded-full transition-all" :class="active === {{ $i }} ? 'w-8 bg-brand' : 'w-3 bg-white/50 group-hover:bg-white'"></span>
                            </button>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" @click="togglePause()" class="touch-target rounded-full bg-black/40 hover:bg-black/60" :aria-label="paused ? '{{ __('Play slideshow') }}' : '{{ __('Pause slideshow') }}'">
                            <x-icon name="pause" class="w-5 h-5" x-show="! paused" /><x-icon name="play" class="w-5 h-5" x-show="paused" x-cloak />
                        </button>
                        <button type="button" @click="rtl ? next() : prev()" class="touch-target rounded-full bg-black/40 hover:bg-black/60 hidden sm:inline-flex" aria-label="{{ __('Previous slide') }}"><x-icon name="prev" class="rtl:rotate-180" /></button>
                        <button type="button" @click="rtl ? prev() : next()" class="touch-target rounded-full bg-black/40 hover:bg-black/60 hidden sm:inline-flex" aria-label="{{ __('Next slide') }}"><x-icon name="next" class="rtl:rotate-180" /></button>
                    </div>
                </div>
            </div>
            <p class="sr-only" aria-live="polite" x-text="(active + 1) + ' / ' + count"></p>
        @endif
    </section>

    {{-- Categories --}}
    @if ($categories->isNotEmpty())
        <section id="categories" class="max-w-7xl mx-auto px-4 mt-14">
            <div class="flex items-end justify-between gap-3 mb-4 md:mb-6">
                <h2 class="heading-display text-xl md:text-2xl">{{ __('Shop by Category') }}</h2>
                <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold hover:text-brand py-2 shrink-0">{{ __('View all categories') }} <x-icon name="arrow" class="w-4 h-4 rtl:rotate-180" /></a>
            </div>
            <div class="-mx-4 px-4 flex gap-3 overflow-x-auto snap-x snap-mandatory scroll-px-4 pb-2 scrollbar-none md:mx-0 md:px-0 md:grid md:grid-cols-3 md:gap-4 md:overflow-visible md:pb-0">
                @foreach ($categories->take(6) as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                       class="group relative shrink-0 snap-start w-[68%] sm:w-[45%] md:w-auto aspect-[4/3] rounded-lg bg-sand overflow-hidden flex items-end p-4 md:p-5 hover:shadow-lg transition">
                        @if ($category->image_url)
                            <img src="{{ $category->image_url }}" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition">
                            <span class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent"></span>
                        @endif
                        <span class="relative heading-display text-lg {{ $category->image_url ? 'text-white' : 'text-ink' }}">{{ $category->localized('name') }}</span>
                        <span class="relative ms-auto text-brand" aria-hidden="true"><x-icon name="arrow" class="w-5 h-5 rtl:rotate-180" /></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Promo banners --}}
    <section class="max-w-7xl mx-auto px-4 mt-10 md:mt-14 grid md:grid-cols-2 gap-4">
        <div class="rounded-lg bg-ink text-white p-6 md:p-10">
            <h3 class="heading-display text-2xl">{{ __('Create your home gym') }}</h3>
            <p class="mt-3 text-gray-300 text-sm max-w-sm">{{ __('Everything you need to train at home, delivered across Kuwait.') }}</p>
            <a href="{{ route('products.index') }}" class="btn-brand mt-6">{{ __('Shop home gym') }}</a>
        </div>
        <div class="rounded-lg bg-sand p-6 md:p-10">
            <h3 class="heading-display text-2xl">{{ __('Commercial gym solutions') }}</h3>
            <p class="mt-3 text-gray-600 text-sm max-w-sm">{{ __('Equipment and advice for gyms, hotels and corporate facilities.') }}</p>
            <a href="{{ route('enquiries.create', ['type' => 'quote']) }}" class="btn-outline mt-6">{{ __('Get a quote') }}</a>
        </div>
    </section>

    {{-- Featured products with category tabs --}}
    @if ($featured->isNotEmpty())
        @php $tabs = $featured->pluck('category')->filter()->unique('id')->values(); @endphp
        <section class="max-w-7xl mx-auto px-4 mt-10 md:mt-14" x-data="{ tab: 'all' }">
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3 mb-4 md:mb-6">
                <h2 class="heading-display text-xl md:text-2xl">{{ __('Featured products') }}</h2>
                <div class="-mx-4 px-4 md:mx-0 md:px-0 flex gap-2 overflow-x-auto scrollbar-none md:flex-wrap text-sm font-semibold">
                    <button type="button" @click="tab = 'all'" :class="tab === 'all' ? 'bg-ink text-white' : 'bg-sand'" class="shrink-0 rounded-full px-4 min-h-[2.75rem]">{{ __('All') }}</button>
                    @foreach ($tabs as $cat)
                        <button type="button" @click="tab = '{{ $cat->id }}'" :class="tab === '{{ $cat->id }}' ? 'bg-ink text-white' : 'bg-sand'" class="shrink-0 rounded-full px-4 min-h-[2.75rem]">{{ $cat->localized('name') }}</button>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 md:gap-6">
                @foreach ($featured as $product)
                    <div x-show="tab === 'all' || tab === '{{ $product->category_id }}'">
                        <x-product-card :product="$product" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Benefits: one compact row on phones (scrolls sideways if it must), four columns with descriptions from tablet up --}}
    <section class="max-w-7xl mx-auto px-4 mt-8 md:mt-14 border-y py-4 md:py-10" aria-label="{{ __('Why SportFit') }}">
        <ul class="flex flex-nowrap items-start justify-between gap-3 py-2 -my-2 overflow-x-auto scrollbar-none snap-x md:grid md:grid-cols-4 md:gap-6 md:overflow-visible">
            @foreach ([
                ['award', __('Quality'), __('Premium quality'), __('Equipment built to last, from trusted makers.')],
                ['truck', __('Fast delivery'), __('Fast delivery across Kuwait'), __('Delivered to your door in every area.')],
                ['wrench', __('Installation'), __('Installation support'), __('Help getting your equipment set up.')],
                ['chat', __('Expert advice'), __('Expert guidance'), __('Talk to us before you buy.')],
            ] as [$icon, $short, $head, $text])
                <li class="flex-1 min-w-[4.75rem] snap-start flex flex-col items-center text-center gap-1.5 md:block md:text-start md:min-w-0">
                    <span class="relative isolate inline-flex items-center justify-center w-9 h-9 md:w-11 md:h-11 rounded-full bg-sand border border-[#0b0b0c1a] text-brand md:mb-3">
                        {{-- Soft sand-to-charcoal glow that fades out behind the icon, matching the site palette --}}
                        <span class="pointer-events-none absolute -inset-3 -z-10 rounded-full bg-[radial-gradient(circle,rgba(242,240,238,1)_0%,rgba(11,11,12,0.07)_48%,rgba(11,11,12,0)_74%)]" aria-hidden="true"></span>
                        <x-icon :name="$icon" class="relative w-5 h-5 md:w-6 md:h-6" />
                    </span>
                    <span class="md:hidden text-[11px] font-semibold leading-tight whitespace-nowrap">{{ $short }}</span>
                    <h4 class="hidden md:block font-bold text-sm uppercase tracking-wide">{{ $head }}</h4>
                    <p class="hidden md:block mt-1 text-sm text-gray-600">{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Other product shelves --}}
    @foreach ($sections as $heading => $products)
        @if ($products->isNotEmpty())
            <section class="max-w-7xl mx-auto px-4 mt-10 md:mt-14">
                <div class="flex items-end justify-between gap-3 mb-4 md:mb-6">
                    <h2 class="heading-display text-xl md:text-2xl">{{ $heading }}</h2>
                    <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold hover:text-brand py-2 shrink-0">{{ __('View all') }} <x-icon name="arrow" class="w-4 h-4 rtl:rotate-180" /></a>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 md:gap-6">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
</x-store-layout>
