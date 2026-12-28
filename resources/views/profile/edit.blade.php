<x-store-layout :title="__('Profile')" :flash="false">
    <div class="max-w-6xl mx-auto px-4 py-5 md:py-8">
        {{-- Account header --}}
        <header class="flex items-center gap-4">
            <span class="grid place-items-center h-14 w-14 md:h-16 md:w-16 shrink-0 rounded-full bg-ink text-white text-xl font-bold" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->first_name ?: $user->name, 0, 1)) }}</span>
            <div class="min-w-0">
                <h1 class="heading-display text-2xl md:text-3xl truncate">{{ $user->name }}</h1>
                <p class="text-sm text-gray-600 truncate" dir="ltr">{{ $user->email }}</p>
            </div>
        </header>

        <div class="mt-5 md:mt-8 grid grid-cols-1 md:grid-cols-[13rem_minmax(0,1fr)] gap-5 md:gap-8 items-start">
            <div class="md:sticky md:top-24">
                <x-account-nav current="overview" />
            </div>

            <div class="space-y-5 md:space-y-6 min-w-0">
                {{-- Overview figures --}}
                <dl class="grid grid-cols-3 gap-3">
                    <div class="rounded-lg border border-ink/10 bg-white p-3 md:p-4">
                        <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Orders') }}</dt>
                        <dd class="mt-1 text-2xl font-bold">{{ $ordersCount }}</dd>
                    </div>
                    <div class="rounded-lg border border-ink/10 bg-white p-3 md:p-4">
                        <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Wishlist') }}</dt>
                        <dd class="mt-1 text-2xl font-bold">{{ $wishlistCount }}</dd>
                    </div>
                    <div class="rounded-lg border border-ink/10 bg-white p-3 md:p-4">
                        <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Member since') }}</dt>
                        <dd class="mt-1 text-base md:text-lg font-bold">{{ $user->created_at?->translatedFormat('M Y') }}</dd>
                    </div>
                </dl>

                {{-- Personal details --}}
                <section id="details" class="rounded-lg border border-ink/10 bg-white p-4 md:p-6" aria-labelledby="details-title">
                    @include('profile.partials.update-profile-information-form')
                </section>

                {{-- Recent orders --}}
                <section id="orders" class="rounded-lg border border-ink/10 bg-white" aria-labelledby="orders-title">
                    <div class="flex items-center justify-between gap-3 p-4 md:p-6 pb-3 md:pb-3">
                        <h2 id="orders-title" class="text-lg font-bold">{{ __('Recent orders') }}</h2>
                        @if ($ordersCount > 0)
                            <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-dark hover:underline min-h-[2.75rem]">{{ __('View all') }} <x-icon name="arrow" class="w-4 h-4 rtl:rotate-180" /></a>
                        @endif
                    </div>
                    <ul class="divide-y divide-ink/10">
                        @forelse ($recentOrders as $order)
                            <li>
                                <a href="{{ route('orders.show', ['token' => $order->access_token]) }}" class="flex items-center justify-between gap-3 px-4 md:px-6 py-3 min-h-[3.5rem] hover:bg-sand/60">
                                    <span class="min-w-0">
                                        <span class="block font-semibold">{{ $order->order_number }}</span>
                                        <span class="block text-sm text-gray-600">{{ __($order->order_status->label()) }} · {{ $order->created_at->timezone(config('sportfit.display_timezone'))->format('d M Y') }}</span>
                                    </span>
                                    <span class="font-semibold whitespace-nowrap">{{ \App\Support\Money::format($order->total_minor) }}</span>
                                </a>
                            </li>
                        @empty
                            <li class="px-4 md:px-6 pb-5 text-gray-600">
                                {{ __('You have not placed any orders yet.') }}
                                <a href="{{ route('products.index') }}" class="font-semibold text-brand-dark hover:underline">{{ __('Shop now') }}</a>
                            </li>
                        @endforelse
                    </ul>
                </section>

                {{-- Default delivery address --}}
                <section id="address" class="rounded-lg border border-ink/10 bg-white p-4 md:p-6" aria-labelledby="address-title">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="address-title" class="text-lg font-bold">{{ __('Delivery address') }}</h2>
                        @if ($defaultAddress)
                            <a href="{{ route('addresses.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-dark hover:underline min-h-[2.75rem]">{{ __('My addresses') }} <x-icon name="arrow" class="w-4 h-4 rtl:rotate-180" /></a>
                        @endif
                    </div>
                    @if ($defaultAddress)
                        <div class="mt-3 rounded-md bg-sand/60 p-4"><x-saved-address :address="$defaultAddress" /></div>
                    @else
                        <p class="mt-1 text-sm text-gray-600">{{ __('Save your addresses to check out faster.') }}</p>
                        <a href="{{ route('addresses.create') }}" class="btn-outline mt-4">{{ __('Add address') }}</a>
                    @endif
                </section>

                {{-- Wishlist --}}
                <section id="wishlist" class="rounded-lg border border-ink/10 bg-white p-4 md:p-6 flex items-center justify-between gap-4" aria-labelledby="wishlist-title">
                    <div>
                        <h2 id="wishlist-title" class="text-lg font-bold">{{ __('My wishlist') }}</h2>
                        <p class="text-sm text-gray-600">{{ trans_choice('{0} No saved products yet.|{1} 1 saved product|[2,*] :count saved products', $wishlistCount, ['count' => $wishlistCount]) }}</p>
                    </div>
                    <a href="{{ route('wishlist.index') }}" class="btn-outline shrink-0">{{ __('Open') }}</a>
                </section>

                {{-- Security --}}
                <section id="security" class="rounded-lg border border-ink/10 bg-white p-4 md:p-6" aria-labelledby="security-title">
                    @include('profile.partials.update-password-form')
                </section>

                {{-- Danger zone. Staff accounts are switched off by the Owner instead. --}}
                @if ($user->role === null)
                <section id="delete" class="rounded-lg border border-brand/30 bg-white p-4 md:p-6" aria-labelledby="delete-title">
                    @include('profile.partials.delete-user-form')
                </section>
                @endif
            </div>
        </div>
    </div>
</x-store-layout>
