<x-store-layout :title="__('Order :number', ['number' => $order->order_number])">
    <div class="max-w-3xl mx-auto px-4 py-8">
        @if (session('success'))
            <div class="bg-green-100 text-green-800 px-4 py-3 rounded mb-6">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="bg-red-100 text-red-800 px-4 py-3 rounded mb-6">{{ session('error') }}</div>
        @endif

        @if ($order->order_status === \App\Enums\OrderStatus::PendingPayment)
            <div class="border border-amber-300 bg-amber-50 rounded p-4 mb-6">
                <p class="font-medium">{{ __('Waiting for your payment') }}</p>
                @if ($order->hold_expires_at && $order->hold_expires_at->isFuture())
                    <p class="text-sm text-gray-600 mt-1">{{ __('We are holding your items until :time.', ['time' => $order->hold_expires_at->timezone(config('sportfit.display_timezone'))->format('H:i')]) }}</p>
                    <form method="POST" action="{{ route('orders.pay', ['token' => $order->access_token]) }}" class="mt-3">
                        @csrf
                        <button class="bg-brand hover:bg-brand-dark font-bold text-white px-5 py-2 rounded">{{ __('Pay now') }}</button>
                    </form>
                @endif
            </div>
        @endif

        <h1 class="text-2xl font-bold">{{ __('Order :number', ['number' => $order->order_number]) }}</h1>
        <p class="mt-1 text-gray-600">{{ __('Status') }}:
            <span class="font-semibold">{{ __($order->order_status->label()) }}</span>
        </p>

        <div class="mt-6 border rounded divide-y">
            @foreach ($order->items as $item)
                <div class="p-3 flex justify-between gap-3 text-sm">
                    <span>{{ $item->product_name }}
                        @if ($item->variant_label && $item->variant_label !== 'Standard')<span class="text-gray-500">({{ $item->variant_label }})</span>@endif
                        × {{ $item->quantity }}</span>
                    <span class="whitespace-nowrap">{{ \App\Support\Money::format($item->total_price_minor) }}</span>
                </div>
            @endforeach
            <div class="p-3 flex justify-between text-sm"><span>{{ __('Subtotal') }}</span><span>{{ \App\Support\Money::format($order->subtotal_minor) }}</span></div>
            <div class="p-3 flex justify-between text-sm"><span>{{ __('Delivery') }}</span><span>{{ \App\Support\Money::format($order->shipping_fee_minor) }}</span></div>
            <div class="p-3 flex justify-between font-bold"><span>{{ __('Total') }}</span><span>{{ \App\Support\Money::format($order->total_minor) }}</span></div>
        </div>

        <div class="mt-6 grid sm:grid-cols-2 gap-6 text-sm">
            <div>
                <h2 class="font-semibold mb-1">{{ __('Delivery address') }}</h2>
                @foreach ($order->address_lines as $line)<div>{{ $line }}</div>@endforeach
            </div>
            <div>
                <h2 class="font-semibold mb-1">{{ __('Payment') }}</h2>
                <div>{{ $order->payment?->payment_method === 'online' ? __('Paid online') : __('Cash on delivery') }}</div>
                @if ($order->tracking_number)
                    <h2 class="font-semibold mt-3 mb-1">{{ __('Tracking number') }}</h2>
                    <div>{{ $order->tracking_number }}</div>
                @endif
            </div>
        </div>

        <div class="mt-8">
            <h2 class="font-semibold mb-2">{{ __('Order history') }}</h2>
            <ol class="space-y-1 text-sm text-gray-700">
                @foreach ($order->statusHistory as $entry)
                    <li>{{ __(\App\Enums\OrderStatus::from($entry->status)->label()) }}
                        <span class="text-gray-400">· {{ $entry->created_at?->timezone(config('sportfit.display_timezone'))->format('d M Y, H:i') }}</span></li>
                @endforeach
            </ol>
        </div>

        <a href="{{ route('orders.invoice', ['token' => $order->access_token]) }}" target="_blank" class="inline-block mt-8 me-6 underline">{{ __('View invoice') }}</a>
        <a href="{{ route('products.index') }}" class="inline-block mt-8 text-gray-600 underline">{{ __('Continue shopping') }}</a>
    </div>
</x-store-layout>
