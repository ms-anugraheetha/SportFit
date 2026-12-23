@php
    $status = $order->order_status;
    $statusClass = match ($status) {
        \App\Enums\OrderStatus::Delivered => 'bg-green-50 text-green-800',
        \App\Enums\OrderStatus::Cancelled => 'bg-red-50 text-red-700',
        \App\Enums\OrderStatus::PendingPayment => 'bg-amber-50 text-amber-800',
        default => 'bg-sand text-ink',
    };
    $street = collect([
        $order->shipping_block ? __('Block').' '.$order->shipping_block : null,
        $order->shipping_address_line_1,
        $order->shipping_address_line_2,
    ])->filter()->implode(', ');
    $place = collect([$order->shipping_city, $order->shipping_state])->filter()->implode(', ');
    $tz = config('sportfit.display_timezone');
@endphp
<x-store-layout :title="__('Order :number', ['number' => $order->order_number])">
    <div class="max-w-3xl mx-auto px-4 py-8 md:py-12">
        {{-- Just placed: a calm confirmation, black text, no banner. --}}
        @if (session('success'))
            <div class="text-center mb-8 md:mb-10" role="status">
                <span class="mx-auto inline-flex items-center justify-center w-14 h-14 rounded-full bg-sand text-brand" aria-hidden="true"><x-icon name="check" class="w-7 h-7" /></span>
                <p class="mt-4 text-xl md:text-2xl font-bold tracking-tight text-ink">{{ session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl bg-red-50 text-red-800 px-4 py-3 mb-6 text-sm" role="alert">{{ session('error') }}</div>
        @endif

        @if ($status === \App\Enums\OrderStatus::PendingPayment)
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 mb-6">
                <p class="font-semibold">{{ __('Waiting for your payment') }}</p>
                @if ($order->hold_expires_at && $order->hold_expires_at->isFuture())
                    <p class="text-sm text-gray-600 mt-1">{{ __('We are holding your items until :time.', ['time' => $order->hold_expires_at->timezone($tz)->format('H:i')]) }}</p>
                    <form method="POST" action="{{ route('orders.pay', ['token' => $order->access_token]) }}" class="mt-4">
                        @csrf
                        <button class="btn-brand rounded-full">{{ __('Pay now') }}</button>
                    </form>
                @endif
            </div>
        @endif

        {{-- Order number and status --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-lg md:text-xl font-bold">{{ __('Order :number', ['number' => $order->order_number]) }}</h1>
            <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-semibold {{ $statusClass }}">
                <span class="sr-only">{{ __('Status') }}: </span>{{ __($status->label()) }}
            </span>
        </div>

        {{-- Items and totals --}}
        <section class="mt-5 rounded-2xl border border-ink/10 overflow-hidden" aria-label="{{ __('Order summary') }}">
            <ul class="divide-y divide-ink/10">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4 p-4 md:p-5">
                        <div class="min-w-0">
                            <p class="font-semibold leading-snug">{{ $item->product_name }}</p>
                            <p class="mt-0.5 text-sm text-gray-500">@if ($item->variant_label && $item->variant_label !== 'Standard'){{ $item->variant_label }} · @endif{{ __('Quantity') }}: {{ $item->quantity }}</p>
                        </div>
                        <p class="shrink-0 font-semibold whitespace-nowrap">{{ \App\Support\Money::format($item->total_price_minor) }}</p>
                    </li>
                @endforeach
            </ul>
            <dl class="bg-sand p-4 md:p-5 space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-gray-600">{{ __('Subtotal') }}</dt><dd>{{ \App\Support\Money::format($order->subtotal_minor) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-600">{{ __('Delivery') }}</dt><dd>{{ \App\Support\Money::format($order->shipping_fee_minor) }}</dd></div>
                <div class="flex justify-between gap-4 pt-2 border-t border-ink/10 text-base font-bold"><dt>{{ __('Total') }}</dt><dd>{{ \App\Support\Money::format($order->total_minor) }}</dd></div>
            </dl>
        </section>

        {{-- Delivery and payment --}}
        <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <section class="rounded-2xl border border-ink/10 p-4 md:p-5">
                <h2 class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Delivery address') }}</h2>
                <p class="mt-2 font-semibold">{{ $order->shipping_full_name }}</p>
                @if ($order->shipping_phone)<p class="text-gray-600"><span dir="ltr">{{ $order->shipping_phone }}</span></p>@endif
                @if ($street)<p class="mt-2 text-gray-700">{{ $street }}</p>@endif
                @if ($order->shipping_landmark)<p class="text-gray-700">{{ $order->shipping_landmark }}</p>@endif
                @if ($place)<p class="text-gray-700">{{ $place }}</p>@endif
                @if ($order->shipping_country)<p class="text-gray-700">{{ $order->shipping_country }}</p>@endif
            </section>
            <section class="rounded-2xl border border-ink/10 p-4 md:p-5">
                <h2 class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Payment') }}</h2>
                <p class="mt-2 font-semibold">{{ $order->payment?->payment_method === 'online' ? __('Paid online') : __('Cash on delivery') }}</p>
                @if ($order->tracking_number)
                    <h2 class="mt-4 text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Tracking number') }}</h2>
                    <p class="mt-2 font-semibold"><span dir="ltr">{{ $order->tracking_number }}</span></p>
                @endif
            </section>
        </div>

        {{-- History as a simple timeline, newest last --}}
        @if ($order->statusHistory->isNotEmpty())
            <section class="mt-4 rounded-2xl border border-ink/10 p-4 md:p-5">
                <h2 class="text-xs font-bold uppercase tracking-wide text-gray-500">{{ __('Order history') }}</h2>
                <ol class="mt-3 space-y-3 text-sm">
                    @foreach ($order->statusHistory as $entry)
                        <li class="flex items-start gap-3">
                            <span class="mt-1.5 w-2 h-2 shrink-0 rounded-full {{ $loop->last ? 'bg-brand' : 'bg-gray-300' }}" aria-hidden="true"></span>
                            <span class="min-w-0">
                                <span class="font-semibold">{{ __(\App\Enums\OrderStatus::from($entry->status)->label()) }}</span>
                                <span class="block text-gray-500">{{ $entry->created_at?->timezone($tz)->format('d M Y, H:i') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <div class="mt-8 flex flex-col sm:flex-row gap-3">
            <a href="{{ route('products.index') }}" class="btn-brand rounded-full">{{ __('Continue shopping') }}</a>
            <a href="{{ route('orders.invoice', ['token' => $order->access_token]) }}" target="_blank" class="btn-outline rounded-full text-ink">{{ __('View invoice') }}</a>
        </div>
    </div>
</x-store-layout>
