<x-store-layout :title="__('My orders')">
    <div class="max-w-6xl mx-auto px-4 py-5 md:py-8">
        <h1 class="heading-display text-2xl md:text-3xl">{{ __('My orders') }}</h1>
        <x-verify-email-reminder class="mt-5" />
        <div class="mt-5 md:mt-8 grid grid-cols-1 md:grid-cols-[13rem_minmax(0,1fr)] gap-5 md:gap-8 items-start">
            <div class="md:sticky md:top-24"><x-account-nav current="orders" /></div>
            <div class="min-w-0">
                @forelse ($orders as $order)
                    <a href="{{ route('orders.show', ['token' => $order->access_token]) }}" class="block rounded-lg border border-ink/10 bg-white p-4 mb-3 hover:bg-sand/60 min-h-[3.5rem]">
                        <div class="flex justify-between gap-3">
                            <span class="font-semibold">{{ $order->order_number }}</span>
                            <span class="font-semibold">{{ \App\Support\Money::format($order->total_minor) }}</span>
                        </div>
                        <div class="text-sm text-gray-600">{{ __($order->order_status->label()) }}
                            · {{ $order->created_at->timezone(config('sportfit.display_timezone'))->format('d M Y') }}</div>
                    </a>
                @empty
                    <div class="rounded-lg border border-ink/10 bg-white p-6 text-gray-600">
                        <p>{{ __('You have not placed any orders yet.') }}</p>
                        <a href="{{ route('products.index') }}" class="btn-brand mt-4">{{ __('Shop now') }}</a>
                    </div>
                @endforelse

                <div class="mt-4">{{ $orders->links() }}</div>
            </div>
        </div>
    </div>
</x-store-layout>
