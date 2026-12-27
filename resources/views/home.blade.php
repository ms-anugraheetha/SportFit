<x-store-layout :flash="true">
    {{-- Hero: one banner. Its picture (or the stock gym photo) is the background; see partials/hero-media to switch to video. --}}
    @php $slides = $banners->isNotEmpty() ? $banners : collect([null]); @endphp
    <section class="relative bg-ink text-white overflow-hidden h-[calc(100svh-7rem-env(safe-area-inset-top)-env(safe-area-inset-bottom))] min-h-[25rem] md:h-[calc(100svh-5rem-env(safe-area-inset-top))] md:min-h-[32rem]"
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

                    <div class="relative h-full container-page flex items-end md:items-center pb-24 md:pb-0">
                        <div class="max-w-xl">
                            @if ($slide)
                                @if ($i === 0) @include('partials.hero-text', ['banner' => $slide, 'tag' => 'h1']) @else @include('partials.hero-text', ['banner' => $slide, 'tag' => 'h2']) @endif
                            @else
                                <h1 class="heading-display text-3xl sm:text-4xl md:text-6xl leading-[1.05]">{{ __('Build a stronger you') }}</h1>
                                <p class="mt-3 md:mt-4 text-base md:text-lg text-gray-300">{{ \App\Models\Setting::quotesEnabled() ? __('Premium equipment for your home gym or your commercial facility.') : __('Premium equipment for your home gym.') }}</p>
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
                <div class="container-page flex items-center justify-between gap-3">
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

    @php
        // One heading style and one rhythm for every section below the hero.
        $sectionGap = 'mt-16 md:mt-24';
        $viewAll = 'inline-flex items-center gap-1.5 text-sm font-semibold hover:text-brand min-h-[2.75rem] shrink-0';
        // A sideways shelf of product cards: swipe on phones, arrow buttons from tablet up. No half-empty rows.
        $shelfData = "{ atStart: true, atEnd: false,
            update() { const e = this.\$refs.row; if (! e) return; const x = Math.abs(e.scrollLeft); this.atStart = x < 8; this.atEnd = x + e.clientWidth >= e.scrollWidth - 8 },
            move(d) { const e = this.\$refs.row; const s = document.documentElement.dir === 'rtl' ? -1 : 1; e.scrollBy({ left: d * s * e.clientWidth * 0.9, behavior: 'smooth' }) } }";
        $shelfRow = '-mx-4 px-4 md:mx-0 md:px-0 flex gap-3 sm:gap-4 lg:gap-6 overflow-x-auto snap-x snap-mandatory scroll-px-4 md:scroll-px-0 scrollbar-none pb-2';
        $shelfItem = 'shrink-0 snap-start w-[46%] sm:w-[31%] lg:w-[calc((100%-4.5rem)/4)] [&>article]:h-full';
    @endphp

    {{-- Promo panels: home and commercial, side by side from tablet up and about one screen tall; stacked on phones.
         The commercial panel shows only while quote requests are on (Admin > Settings); otherwise the home panel fills the row. --}}
    @php
        $quotesEnabled = \App\Models\Setting::quotesEnabled();
        $panels = [['images/promo/home-gym.webp', __('For your home'), __('Create your home gym'), __('Everything you need to train at home, delivered across Kuwait.'), route('products.index'), __('Shop home gym'), 'btn-brand']];
        if ($quotesEnabled) {
            $panels[] = ['images/promo/commercial-gym.webp', __('For your business'), __('Commercial gym solutions'), __('Equipment and advice for gyms, hotels and corporate facilities.'), route('enquiries.create', ['type' => 'quote']), __('Get a quote'), 'btn-outline text-white hover:bg-white hover:text-ink'];
        }
    @endphp
    <section class="container-page mt-4 md:mt-8 grid grid-cols-1 {{ $quotesEnabled ? 'md:grid-cols-2' : '' }} gap-4 md:gap-6" aria-label="{{ $quotesEnabled ? __('Home and commercial gyms') : __('For your home') }}">
        @foreach ($panels as [$photo, $eyebrow, $heading, $text, $url, $button, $buttonClass])
            <article class="group relative isolate overflow-hidden rounded-2xl flex items-end h-[calc(50svh-3rem)] min-h-[18rem] {{ $quotesEnabled ? 'md:h-[calc(100svh-8rem)] md:min-h-[34rem] md:max-h-[56rem]' : 'md:h-[34rem]' }} bg-ink text-white">
                <img src="{{ asset($photo) }}" alt="" loading="lazy" decoding="async" width="1400" height="1400" class="absolute inset-0 -z-10 w-full h-full object-cover transition duration-700 group-hover:scale-105">
                <div class="absolute inset-0 -z-10 bg-gradient-to-t from-black/90 via-black/35 to-black/0" aria-hidden="true"></div>
                <div class="w-full p-6 sm:p-8 lg:p-12">
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-white/70">{{ $eyebrow }}</p>
                    <h2 class="mt-2 heading-display text-2xl sm:text-3xl lg:text-5xl leading-[1.05] max-w-md">{{ $heading }}</h2>
                    <p class="mt-3 text-sm md:text-base text-gray-200 max-w-sm">{{ $text }}</p>
                    <a href="{{ $url }}" class="{{ $buttonClass }} mt-5 md:mt-7">{{ $button }}</a>
                </div>
            </article>
        @endforeach
    </section>

    {{-- Categories: two per row on phones, four on desktop --}}
    @if ($categories->isNotEmpty())
        <section id="categories" class="container-page {{ $sectionGap }} scroll-mt-24">
            <div class="flex items-end justify-between gap-3 mb-5 md:mb-8">
                <h2 class="heading-display text-2xl md:text-3xl">{{ __('Shop by Category') }}</h2>
                <a href="{{ route('products.index') }}" class="{{ $viewAll }}">{{ __('View all categories') }} <x-icon name="arrow" class="w-4 h-4 rtl:rotate-180" /></a>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6">
                @foreach ($categories->take(8) as $category)
                    @php $photo = $category->display_image_is_photo; @endphp
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                       class="group relative isolate aspect-[4/5] rounded-2xl bg-sand overflow-hidden flex items-end p-4 md:p-6">
                        <img src="{{ $category->display_image_url }}" alt="" loading="lazy" class="absolute inset-0 -z-10 w-full h-full object-cover transition duration-700 group-hover:scale-105">
                        @if ($photo)<span class="absolute inset-0 -z-10 bg-gradient-to-t from-black/80 via-black/20 to-transparent" aria-hidden="true"></span>@endif
                        <span class="flex-1 min-w-0 heading-display text-base sm:text-lg md:text-xl {{ $photo ? 'text-white' : 'text-ink' }}">{{ $category->localized('name') }}</span>
                        <span class="shrink-0 hidden sm:inline-flex items-center justify-center w-9 h-9 md:w-10 md:h-10 rounded-full bg-white text-ink transition group-hover:bg-brand group-hover:text-white" aria-hidden="true"><x-icon name="arrow" class="w-4 h-4 rtl:rotate-180" /></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Featured products with main-category tabs --}}
    @if ($featured->isNotEmpty())
        {{-- Tabs are main categories: a product in a subcategory sits under its main category's tab. --}}
        @php $tabs = $featured->map(fn ($p) => $p->category?->root())->filter()->unique('id')->values(); @endphp
        <section class="container-page {{ $sectionGap }}" x-data="{{ substr($shelfData, 0, -1) }}, tab: 'all' }" x-init="update(); $watch('tab', () => { $refs.row.scrollTo({ left: 0 }); $nextTick(() => update()) })">
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3 mb-5 md:mb-8">
                <h2 class="heading-display text-2xl md:text-3xl">{{ __('Featured products') }}</h2>
                <div class="flex items-center gap-3 min-w-0">
                    <div class="-mx-4 px-4 md:mx-0 md:px-0 flex gap-2 overflow-x-auto scrollbar-none text-sm font-semibold">
                        <button type="button" @click="tab = 'all'" :class="tab === 'all' ? 'bg-ink text-white' : 'bg-sand hover:bg-gray-200'" class="shrink-0 rounded-full px-4 min-h-[2.75rem]">{{ __('All') }}</button>
                        @foreach ($tabs as $cat)
                            <button type="button" @click="tab = '{{ $cat->id }}'" :class="tab === '{{ $cat->id }}' ? 'bg-ink text-white' : 'bg-sand hover:bg-gray-200'" class="shrink-0 rounded-full px-4 min-h-[2.75rem]">{{ $cat->localized('name') }}</button>
                        @endforeach
                    </div>
                    @include('partials.shelf-arrows')
                </div>
            </div>
            <div x-ref="row" @scroll.passive="update()" class="{{ $shelfRow }}">
                @foreach ($featured as $product)
                    <div class="{{ $shelfItem }}" x-show="tab === 'all' || tab === '{{ $product->category?->root()->id }}'">
                        <x-product-card :product="$product" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Benefits: a calm sand panel. One compact row on phones, four columns with descriptions from tablet up. --}}
    <section class="container-page {{ $sectionGap }}" aria-label="{{ __('Why SportFit') }}">
        <ul class="rounded-2xl bg-sand px-3 py-5 md:px-10 md:py-10 flex flex-nowrap items-start justify-between gap-3 overflow-x-auto scrollbar-none md:grid md:grid-cols-4 md:gap-8 md:overflow-visible">
            @foreach ([
                ['award', __('Quality'), __('Premium quality'), __('Equipment built to last, from trusted makers.')],
                ['truck', __('Fast delivery'), __('Fast delivery across Kuwait'), __('Delivered to your door in every area.')],
                ['wrench', __('Installation'), __('Installation support'), __('Help getting your equipment set up.')],
                ['chat', __('Expert advice'), __('Expert guidance'), __('Talk to us before you buy.')],
            ] as [$icon, $short, $head, $text])
                <li class="flex-1 min-w-[4.75rem] flex flex-col items-center text-center gap-1.5 md:flex-row md:items-start md:text-start md:gap-4 md:min-w-0">
                    <span class="shrink-0 inline-flex items-center justify-center w-10 h-10 md:w-12 md:h-12 rounded-full bg-white text-brand shadow-sm">
                        <x-icon :name="$icon" class="w-5 h-5 md:w-6 md:h-6" />
                    </span>
                    <span class="md:hidden text-[11px] font-semibold leading-tight whitespace-nowrap">{{ $short }}</span>
                    <div class="hidden md:block">
                        <h3 class="font-bold text-sm uppercase tracking-wide">{{ $head }}</h3>
                        <p class="mt-1 text-sm text-gray-600">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Other product shelves --}}
    @foreach ($sections as $heading => $products)
        @if ($products->isNotEmpty())
            <section class="container-page {{ $sectionGap }} {{ $loop->last ? 'mb-16 md:mb-24' : '' }}" x-data="{{ $shelfData }}" x-init="update()">
                <div class="flex items-end justify-between gap-3 mb-5 md:mb-8">
                    <h2 class="heading-display text-2xl md:text-3xl">{{ $heading }}</h2>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('products.index') }}" class="{{ $viewAll }}">{{ __('View all') }} <x-icon name="arrow" class="w-4 h-4 rtl:rotate-180" /></a>
                        @include('partials.shelf-arrows')
                    </div>
                </div>
                <div x-ref="row" @scroll.passive="update()" class="{{ $shelfRow }}">
                    @foreach ($products as $product)
                        <div class="{{ $shelfItem }}"><x-product-card :product="$product" /></div>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
</x-store-layout>
