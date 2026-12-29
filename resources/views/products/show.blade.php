@php
    $variantData = $product->variants->map(fn ($v) => [
        'id' => $v->id,
        'label' => $v->label,
        'price' => \App\Support\Money::format($v->price_minor),
        'stock' => $v->available_quantity,
        'low' => $v->is_low_stock,
    ])->values();
    $firstInStock = $product->variants->first(fn ($v) => $v->available_quantity > 0) ?? $product->variants->first();
    $gallery = collect([$product->primary_image])->merge($product->images)->filter()->pluck('url')->unique()->values();
    $showPicker = $product->variants->count() > 1 || ($product->variants->count() === 1 && $product->variants->first()->attributeValues->isNotEmpty());
    $name = $product->localized('name');
    $saved = app(\App\Services\WishlistService::class)->has(auth()->user(), $product->id);
    $reviewCount = (int) $product->reviews_count;
    $average = $reviewCount ? (float) $product->reviews_avg_rating : 0;
    $crumbCategory = $product->category;
    $crumbParent = $crumbCategory?->parent;
    $reviewSent = session('review_sent');
    $quotesEnabled = \App\Models\Setting::quotesEnabled();

    // SEO fields are English; Arabic pages use the Arabic name and short description.
    $english = app()->getLocale() === 'en';
    $pageTitle = $english && $product->meta_title ? $product->meta_title : $name;
    $pageDescription = $english && $product->meta_description ? $product->meta_description : ($product->localized('short_description') ?: $product->localized('description'));
    $productJson = \App\Support\Seo::productJson($product, route('products.show', $product->slug));

    $input = 'mt-1.5 w-full min-h-[2.75rem] rounded-xl border-gray-300 bg-white focus:border-ink focus:ring-ink';
    $heart = 'M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z';
@endphp
<x-store-layout :title="$pageTitle" :description="$pageDescription" :image="$gallery->first()" :bottom-nav="false">
    <x-slot:head>
        @if ($productJson)
            <script type="application/ld+json">{!! $productJson !!}</script>
        @endif
    </x-slot:head>
    {{-- "Added to cart" and similar: a short pop-up above the sticky purchase bar on phones. The review thank-you stays in the reviews section. --}}
    @if (session('success') && ! $reviewSent)
        <x-toast :message="session('success')" bottom="bottom-[calc(6rem+env(safe-area-inset-bottom))] md:bottom-8" />
    @endif

    <div class="container-page pb-28 md:pb-20">
        <nav class="flex flex-wrap items-center gap-x-2 min-h-[2.75rem] py-2 text-xs text-gray-500" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}" class="hover:text-brand py-2">{{ __('Home') }}</a><span aria-hidden="true">/</span>
            @if ($crumbParent)<a href="{{ route('products.index', ['category' => $crumbParent->slug]) }}" class="hover:text-brand py-2">{{ $crumbParent->localized('name') }}</a><span aria-hidden="true">/</span>@endif
            @if ($crumbCategory)<a href="{{ route('products.index', ['category' => $crumbCategory->slug]) }}" class="hover:text-brand py-2">{{ $crumbCategory->localized('name') }}</a><span aria-hidden="true">/</span>@else<a href="{{ route('products.index') }}" class="hover:text-brand py-2">{{ __('Shop') }}</a><span aria-hidden="true">/</span>@endif
            <span class="text-ink line-clamp-1">{{ $name }}</span>
        </nav>

        @if (session('error'))
            <div class="mt-2 rounded-xl bg-red-50 text-red-800 px-4 py-3 text-sm" role="alert">{{ session('error') }}</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-12 mt-2 md:mt-4">
            {{-- Gallery --}}
            <div x-data="gallery(@js($gallery))" class="min-w-0 lg:col-span-7">
                <div data-photo class="group relative aspect-square bg-sand flex items-center justify-center text-gray-400 overflow-hidden -mx-4 sm:mx-0 sm:rounded-2xl touch-pan-y focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink"
                     @touchstart.passive="start($event)" @touchend.passive="end($event)"
                     @keydown.left.prevent="go(index + (document.documentElement.dir === 'rtl' ? 1 : -1))" @keydown.right.prevent="go(index + (document.documentElement.dir === 'rtl' ? -1 : 1))" tabindex="0" role="group" aria-roledescription="carousel" aria-label="{{ __('Product photos') }}">
                    <template x-if="main"><img :src="main" alt="{{ $name }}" class="w-full h-full object-cover" fetchpriority="high" decoding="async"></template>
                    <template x-if="!main"><span>{{ __('No Image') }}</span></template>
                    @if ($gallery->count() > 1)
                        <button type="button" @click="go(index - 1)" class="hidden md:flex absolute start-4 top-1/2 -translate-y-1/2 w-11 h-11 items-center justify-center rounded-full bg-white/90 text-ink shadow opacity-0 group-hover:opacity-100 focus:opacity-100 transition hover:bg-white" aria-label="{{ __('Previous photo') }}"><x-icon name="prev" class="w-5 h-5 rtl:rotate-180" /></button>
                        <button type="button" @click="go(index + 1)" class="hidden md:flex absolute end-4 top-1/2 -translate-y-1/2 w-11 h-11 items-center justify-center rounded-full bg-white/90 text-ink shadow opacity-0 group-hover:opacity-100 focus:opacity-100 transition hover:bg-white" aria-label="{{ __('Next photo') }}"><x-icon name="next" class="w-5 h-5 rtl:rotate-180" /></button>
                        <span class="absolute bottom-3 end-3 rounded-full bg-black/60 text-white text-xs font-semibold px-2.5 py-1" aria-hidden="true" x-text="(index + 1) + ' / ' + images.length"></span>
                    @endif
                </div>
                @if ($gallery->count() > 1)
                    <div class="flex gap-2 md:gap-3 mt-3 overflow-x-auto scrollbar-none snap-x p-1">
                        @foreach ($gallery as $i => $url)
                            <button type="button" @click="index = {{ $i }}" class="shrink-0 snap-start rounded-xl overflow-hidden bg-sand transition" :class="index === {{ $i }} ? 'ring-2 ring-ink ring-offset-2' : 'opacity-70 hover:opacity-100'" aria-label="{{ __('Photo :n', ['n' => $i + 1]) }}" :aria-current="index === {{ $i }}">
                                <img src="{{ $url }}" alt="" loading="lazy" class="w-16 h-16 md:w-20 md:h-20 object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Buying box --}}
            <div class="min-w-0 lg:col-span-5 lg:sticky lg:top-24 self-start" x-data="{ selected: {{ $firstInStock?->id ?? 'null' }}, variants: @js($variantData), qty: 1,
                           get current() { return this.variants.find(v => v.id === this.selected) },
                           get max() { return this.current ? Math.min(this.current.stock, 99) : 1 } }">
                @if ($crumbCategory)
                    <a href="{{ route('products.index', ['category' => $crumbCategory->slug]) }}" class="inline-flex min-h-[2.75rem] items-center text-xs font-bold uppercase tracking-[0.2em] text-brand hover:text-brand-dark">{{ $crumbCategory->localized('name') }}</a>
                @endif
                <h1 class="heading-display text-2xl md:text-4xl leading-tight">{{ $name }}</h1>

                @if ($reviewCount)
                    <a href="#reviews" class="mt-2 inline-flex items-center gap-2 min-h-[2.75rem] text-sm hover:text-brand">
                        <span class="font-semibold"><span class="text-amber-500">★</span> {{ number_format($average, 1) }}</span>
                        <span class="text-gray-500 underline underline-offset-4">{{ trans_choice(':count review|:count reviews', $reviewCount, ['count' => $reviewCount]) }}</span>
                    </a>
                @endif

                @if ($product->variants->isEmpty())
                    <p class="mt-6 inline-flex items-center gap-2 rounded-full bg-red-50 text-red-700 px-3 py-1.5 text-sm font-semibold"><span class="w-2 h-2 rounded-full bg-red-600"></span>{{ __('Out of Stock') }}</p>
                @else
                    <p class="mt-4 text-3xl md:text-4xl font-extrabold tracking-tight" x-text="current ? current.price : ''"></p>
                @endif

                @if ($product->localized('short_description'))
                    <p class="mt-4 text-gray-600 leading-relaxed">{{ $product->localized('short_description') }}</p>
                @endif

                @if ($product->variants->isNotEmpty())
                    <div class="mt-6 border-t border-ink/10 pt-6">
                        @if ($showPicker)
                            <p class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Options') }}</p>
                            <div class="mt-3 flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('Options') }}">
                                @foreach ($product->variants as $variant)
                                    <button type="button" role="radio" :aria-checked="selected === {{ $variant->id }}" @click="selected = {{ $variant->id }}; qty = 1"
                                            class="rounded-full border px-5 min-h-[2.75rem] text-sm font-semibold transition {{ $variant->available_quantity <= 0 ? 'text-gray-400 line-through' : '' }}"
                                            :class="selected === {{ $variant->id }} ? 'border-ink bg-ink text-white' : 'border-gray-300 hover:border-ink'">
                                        {{ $variant->label }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <p class="text-sm font-semibold {{ $showPicker ? 'mt-4' : '' }}" aria-live="polite">
                            <span x-show="current && current.stock <= 0" class="inline-flex items-center gap-2 text-red-700"><span class="w-2 h-2 rounded-full bg-red-600"></span>{{ __('Out of Stock') }}</span>
                            <span x-show="current && current.stock > 0 && current.low" class="inline-flex items-center gap-2 text-amber-700"><span class="w-2 h-2 rounded-full bg-amber-500"></span>{{ __('Low stock') }}</span>
                            <span x-show="current && current.stock > 0 && !current.low" class="inline-flex items-center gap-2 text-green-700"><span class="w-2 h-2 rounded-full bg-green-600"></span>{{ __('In stock') }}</span>
                        </p>

                        {{-- Quantity sits here on every screen. On phones the sticky bar below holds the Add to cart button and submits this same form. --}}
                        <form id="add-to-cart" method="POST" action="{{ route('cart.add') }}" data-cart-add class="mt-4 flex items-stretch gap-3">
                            @csrf
                            <input type="hidden" name="product_variant_id" :value="selected">
                            <input type="hidden" name="quantity" :value="qty">
                            <div class="flex items-center rounded-full border border-gray-300" role="group" aria-label="{{ __('Quantity') }}">
                                <button type="button" class="touch-target text-xl disabled:opacity-30" @click="qty = Math.max(1, qty - 1)" aria-label="{{ __('Decrease quantity') }}" :disabled="qty <= 1">−</button>
                                <span class="w-8 text-center font-semibold" x-text="qty"></span>
                                <button type="button" class="touch-target text-xl disabled:opacity-30" @click="qty = Math.min(max, qty + 1)" aria-label="{{ __('Increase quantity') }}" :disabled="! current || qty >= max">+</button>
                            </div>
                            <button type="submit" class="hidden md:inline-flex btn-brand flex-1 rounded-full disabled:opacity-40" :disabled="!current || current.stock <= 0">
                                <x-icon name="cart" class="w-5 h-5 me-2" />{{ __('Add to Cart') }}
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Wishlist: logged-in customers toggle; guests log in first and the product is saved afterwards. --}}
                <div class="mt-2">
                    @auth
                        <form method="POST" action="{{ route('wishlist.toggle', $product->slug) }}" data-wishlist-toggle data-text-on="{{ __('Remove from wishlist') }}" data-text-off="{{ __('Add to wishlist') }}">
                            @csrf
                            <button type="submit" aria-pressed="{{ $saved ? 'true' : 'false' }}" class="inline-flex items-center gap-2 min-h-[2.75rem] text-sm font-semibold hover:text-brand {{ $saved ? 'text-brand' : '' }}">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="{{ $saved ? 'currentColor' : 'none' }}" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $heart }}"/></svg>
                                <span data-wishlist-text>{{ $saved ? __('Remove from wishlist') : __('Add to wishlist') }}</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('wishlist.save', $product->slug) }}" class="inline-flex items-center gap-2 min-h-[2.75rem] text-sm font-semibold hover:text-brand">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $heart }}"/></svg>
                            {{ __('Add to wishlist') }}
                        </a>
                    @endauth
                </div>

                {{-- Reassurance: facts only (delivery, cash on delivery, dispatch time), plus the route for gyms. --}}
                <ul class="mt-4 rounded-2xl bg-sand divide-y divide-ink/10 text-sm">
                    <li class="flex gap-3 p-4">
                        <x-icon name="truck" class="w-5 h-5 shrink-0 text-brand mt-0.5" />
                        <div><p class="font-semibold">{{ __('Fast delivery across Kuwait') }}</p><p class="text-gray-600">{{ __('Delivery fees are added at checkout.') }}</p></div>
                    </li>
                    @if (\App\Models\Setting::cashOnDeliveryEnabled())
                        <li class="flex gap-3 p-4">
                            <x-icon name="cash" class="w-5 h-5 shrink-0 text-brand mt-0.5" />
                            <div><p class="font-semibold">{{ __('Cash on delivery') }}</p><p class="text-gray-600">{{ __('Pay in cash when your order arrives.') }}</p></div>
                        </li>
                    @endif
                    @if ($product->dispatch_time)
                        <li class="flex gap-3 p-4">
                            <x-icon name="clock" class="w-5 h-5 shrink-0 text-brand mt-0.5" />
                            <div><p class="font-semibold">{{ __('Dispatch time') }}</p><p class="text-gray-600">{{ $product->dispatch_time }}</p></div>
                        </li>
                    @endif
                    <li class="flex gap-3 p-4">
                        <x-icon name="chat" class="w-5 h-5 shrink-0 text-brand mt-0.5" />
                        <div>
                            <p class="font-semibold">{{ $quotesEnabled ? __('Buying for a gym or need advice?') : __('Need advice before you buy?') }}</p>
                            <p class="flex flex-wrap gap-x-4">
                                @if ($quotesEnabled)<a href="{{ route('enquiries.create', ['type' => 'quote', 'product' => $product->slug]) }}" class="inline-flex items-center min-h-[2.75rem] font-semibold underline underline-offset-4 hover:text-brand">{{ __('Get a quote') }}</a>@endif
                                <a href="{{ route('enquiries.create', ['type' => 'callback', 'product' => $product->slug]) }}" class="inline-flex items-center min-h-[2.75rem] font-semibold underline underline-offset-4 hover:text-brand">{{ __('Request a callback') }}</a>
                            </p>
                        </div>
                    </li>
                </ul>

                @if ($product->variants->isNotEmpty())
                    {{-- Phones: a sticky purchase bar that submits the form above. --}}
                    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-ink/10 shadow-[0_-4px_16px_rgba(0,0,0,0.08)] px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] flex items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-extrabold text-lg leading-tight truncate" x-text="current ? current.price : ''"></p>
                            <p class="text-xs truncate" :class="current && current.stock <= 0 ? 'text-red-600' : 'text-gray-500'" x-text="current ? (current.stock <= 0 ? '{{ __('Out of Stock') }}' : current.label + ' × ' + qty) : ''"></p>
                        </div>
                        <button type="submit" form="add-to-cart" class="btn-brand rounded-full disabled:opacity-40" :disabled="!current || current.stock <= 0">{{ __('Add to Cart') }}</button>
                    </div>
                @endif
            </div>
        </div>

        {{-- Description and specifications --}}
        <section class="mt-16 md:mt-24 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12" aria-labelledby="about-title">
            <div class="lg:col-span-7 min-w-0">
                <h2 id="about-title" class="heading-display text-2xl md:text-3xl">{{ __('About this product') }}</h2>
                <p class="mt-4 text-gray-700 leading-relaxed whitespace-pre-line">{{ $product->localized('description') ?: __('No description available.') }}</p>
            </div>
            @if ($product->specs->isNotEmpty())
                <div class="lg:col-span-5 min-w-0">
                    <h2 class="heading-display text-2xl md:text-3xl">{{ __('Specifications') }}</h2>
                    <dl class="mt-4 rounded-2xl bg-sand divide-y divide-ink/10 text-sm">
                        @foreach ($product->specs as $spec)
                            <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-3 px-4 py-3">
                                <dt class="text-gray-600">{{ $spec->localized('name') }}</dt>
                                <dd class="font-semibold">{{ $spec->localized('value') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </section>

        {{-- Reviews: summary on the side, the form opens on request, reviews as cards. --}}
        <section id="reviews" class="mt-16 md:mt-24 scroll-mt-24 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12" aria-labelledby="reviews-title"
                 x-data="{ open: {{ $errors->any() ? 'true' : 'false' }} }">
            <div class="lg:col-span-4 lg:sticky lg:top-24 self-start">
                <h2 id="reviews-title" class="heading-display text-2xl md:text-3xl">{{ __('Reviews') }}</h2>
                @if ($reviewCount)
                    <div class="mt-4 flex items-end gap-3">
                        <span class="text-5xl font-extrabold leading-none">{{ number_format($average, 1) }}</span>
                        <div class="pb-1">
                            <x-stars :rating="$average" class="text-xl" />
                            <p class="mt-1 text-sm text-gray-500">{{ trans_choice('Based on :count review|Based on :count reviews', $reviewCount, ['count' => $reviewCount]) }}</p>
                        </div>
                    </div>
                @else
                    <p class="mt-4 text-gray-600">{{ __('No reviews yet. Be the first to review this product.') }}</p>
                @endif
                @unless ($reviewSent)
                    <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="review-form"
                            class="mt-5 btn-outline rounded-full w-full sm:w-auto">{{ __('Write a review') }}</button>
                @endunless
            </div>

            <div class="lg:col-span-8 min-w-0 space-y-4">
                @if ($reviewSent)
                    <div class="flex gap-3 rounded-2xl bg-sand p-5" role="status">
                        <span class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-full bg-brand text-white"><x-icon name="check" class="w-4 h-4" /></span>
                        <p class="font-semibold self-center">{{ session('success') }}</p>
                    </div>
                @endif

                <form id="review-form" x-show="open" x-cloak x-transition.opacity method="POST" action="{{ route('reviews.store', $product->slug) }}" enctype="multipart/form-data"
                      class="rounded-2xl bg-sand p-5 md:p-8 space-y-5" x-data="{ rating: {{ (int) old('rating', 5) }}, hover: 0 }">
                    @csrf
                    <h3 class="font-bold text-lg">{{ __('Write a review') }}</h3>
                    @if ($errors->any())
                        <div class="rounded-xl bg-red-50 text-red-800 px-4 py-3 text-sm" role="alert"><ul class="list-disc ps-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif
                    <div>
                        <p class="text-sm font-semibold" id="rating-label">{{ __('Your rating') }}</p>
                        <input type="hidden" name="rating" :value="rating">
                        <div class="mt-1 flex" role="radiogroup" aria-labelledby="rating-label" @mouseleave="hover = 0">
                            @foreach (range(1, 5) as $n)
                                <button type="button" role="radio" class="touch-target text-3xl leading-none transition" @click="rating = {{ $n }}" @mouseenter="hover = {{ $n }}"
                                        :aria-checked="rating === {{ $n }}" :class="(hover || rating) >= {{ $n }} ? 'text-amber-500' : 'text-gray-300'" aria-label="{{ __(':n out of 5', ['n' => $n]) }}">★</button>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold" for="reviewer_name">{{ __('Full name') }}</label>
                            <input id="reviewer_name" name="reviewer_name" required value="{{ old('reviewer_name', auth()->user()?->name) }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold" for="reviewer_email">{{ __('Email') }}</label>
                            <input id="reviewer_email" name="reviewer_email" type="email" required dir="ltr" value="{{ old('reviewer_email', auth()->user()?->email) }}" class="{{ $input }}" aria-describedby="email-note">
                            <p id="email-note" class="text-xs text-gray-500 mt-1.5">{{ auth()->check() ? __('Not shown on the site.') : __('Not shown on the site. Bought this product? Log in first to get the Verified Buyer badge.') }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold" for="review">{{ __('Your review') }}</label>
                        <textarea id="review" name="review" rows="4" required class="{{ $input }}">{{ old('review') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold" for="images">{{ __('Photos (optional, up to 3)') }}</label>
                        <input id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png"
                               class="mt-1.5 block w-full text-sm text-gray-600 file:me-3 file:min-h-[2.75rem] file:rounded-full file:border-0 file:bg-ink file:px-5 file:text-sm file:font-semibold file:text-white hover:file:bg-black file:cursor-pointer">
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="btn-brand rounded-full w-full sm:w-auto">{{ __('Submit review') }}</button>
                        <button type="button" @click="open = false" class="inline-flex items-center min-h-[2.75rem] px-3 text-sm font-semibold text-gray-600 hover:text-ink">{{ __('Cancel') }}</button>
                    </div>
                </form>

                @foreach ($product->reviews as $review)
                    <article class="rounded-2xl border border-ink/10 p-5">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <x-stars :rating="$review->rating" />
                            <span class="sr-only">{{ __(':n out of 5', ['n' => (int) $review->rating]) }}</span>
                            @if ($review->verified_purchase)
                                <span class="inline-flex items-center gap-1 rounded-full bg-green-50 text-green-800 px-2.5 py-0.5 text-xs font-semibold"><x-icon name="check" class="w-3.5 h-3.5" />{{ __('Verified Buyer') }}</span>
                            @endif
                        </div>
                        <p class="mt-3 text-gray-700 leading-relaxed whitespace-pre-line">{{ $review->review }}</p>
                        @if ($review->images->isNotEmpty())
                            <div class="flex gap-2 mt-3">@foreach ($review->images as $img)<a href="{{ $img->url }}" target="_blank" rel="noopener" class="rounded-xl overflow-hidden"><img src="{{ $img->url }}" alt="" loading="lazy" class="h-20 w-20 object-cover"></a>@endforeach</div>
                        @endif
                        <p class="mt-3 text-sm">
                            <span class="font-semibold">{{ $review->reviewer_name ?? $review->user?->first_name ?? __('Customer') }}</span>
                            @if ($review->created_at)<span class="text-gray-500"> · {{ $review->created_at->translatedFormat('j M Y') }}</span>@endif
                        </p>
                    </article>
                @endforeach
            </div>
        </section>

        @if ($related->isNotEmpty())
            <section class="mt-16 md:mt-24" aria-labelledby="related-title">
                <h2 id="related-title" class="heading-display text-2xl md:text-3xl">{{ __('Related products') }}</h2>
                <div class="mt-6 grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-store-layout>
