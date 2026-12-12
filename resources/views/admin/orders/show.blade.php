<x-admin-layout :title="'Order '.$order->order_number">
    <div class="flex flex-wrap items-center gap-3 mb-4 text-sm">
        <a href="{{ route('admin.orders.index') }}" class="text-blue-600">← All orders</a>
        <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="bg-gray-200 px-3 py-1 rounded">Invoice</a>
        <span class="ms-auto px-3 py-1 rounded bg-gray-900 text-white">{{ $order->order_status->label() }}</span>
    </div>

    <div class="grid md:grid-cols-3 gap-4">
        <div class="md:col-span-2 space-y-4">
            <div class="bg-white rounded shadow-sm divide-y">
                @foreach ($order->items as $item)
                    <div class="p-3 flex justify-between gap-3 text-sm">
                        <span>{{ $item->product_name }}
                            @if ($item->variant_label && $item->variant_label !== 'Standard')<span class="text-gray-500">({{ $item->variant_label }})</span>@endif
                            × {{ $item->quantity }}</span>
                        <span class="whitespace-nowrap">{{ \App\Support\Money::format($item->total_price_minor) }}</span>
                    </div>
                @endforeach
                <div class="p-3 flex justify-between text-sm"><span>Subtotal</span><span>{{ \App\Support\Money::format($order->subtotal_minor) }}</span></div>
                <div class="p-3 flex justify-between text-sm"><span>Delivery ({{ $order->shipping_city }})</span><span>{{ \App\Support\Money::format($order->shipping_fee_minor) }}</span></div>
                <div class="p-3 flex justify-between font-semibold"><span>Total</span><span>{{ \App\Support\Money::format($order->total_minor) }}</span></div>
            </div>

            <div class="bg-white rounded shadow-sm p-4 text-sm">
                <h2 class="font-semibold mb-2">History</h2>
                <ol class="space-y-2">
                    @foreach ($order->statusHistory as $entry)
                        <li>
                            <span class="font-medium">{{ \App\Enums\OrderStatus::tryFrom($entry->status)?->label() ?? $entry->status }}</span>
                            <span class="text-gray-500">· {{ $entry->created_at?->timezone(config('sportfit.display_timezone'))->format('d M Y H:i') }}
                                · {{ $entry->changedBy?->name ?? 'Customer / system' }}</span>
                            @if ($entry->notes)<div class="text-gray-600">{{ $entry->notes }}</div>@endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <div class="space-y-4">
            <div class="bg-white rounded shadow-sm p-4 text-sm">
                <h2 class="font-semibold mb-2">Customer</h2>
                @foreach ($order->address_lines as $line)<div>{{ $line }}</div>@endforeach
                <div class="mt-2"><a class="text-blue-600" href="mailto:{{ $order->email }}">{{ $order->email }}</a></div>
                @if ($order->user)<div class="mt-1"><a class="text-blue-600" href="{{ route('admin.customers.show', $order->user) }}">Customer account</a></div>@else<div class="mt-1 text-gray-500">Guest checkout</div>@endif
                @if ($order->notes)<div class="mt-3"><span class="font-medium">Customer notes:</span> {{ $order->notes }}</div>@endif
            </div>

            <div class="bg-white rounded shadow-sm p-4 text-sm">
                <h2 class="font-semibold mb-2">Payment</h2>
                <div>{{ $order->payment?->payment_method === 'online' ? 'Online payment ('.$order->payment->gateway.')' : 'Cash on delivery' }} · {{ ucfirst($order->payment?->status ?? 'pending') }}</div>
                @if ($order->hold_expires_at && $order->order_status === \App\Enums\OrderStatus::PendingPayment)<div class="text-gray-500">Stock held until {{ $order->hold_expires_at->timezone(config('sportfit.display_timezone'))->format('d M H:i') }}</div>@endif
                @if ($order->payment?->paid_at)<div class="text-gray-500">{{ $order->payment->paid_at->timezone(config('sportfit.display_timezone'))->format('d M Y H:i') }}</div>@endif
                @if ($order->order_status === \App\Enums\OrderStatus::Delivered && $order->payment?->payment_method === 'cod' && $order->payment?->status !== 'paid')
                    <form method="POST" action="{{ route('admin.orders.cash', $order) }}" class="mt-2">@csrf
                        <button class="bg-gray-900 text-white px-3 py-1 rounded">Mark cash received</button>
                    </form>
                @endif
            </div>

            <div class="bg-white rounded shadow-sm p-4 text-sm">
                <h2 class="font-semibold mb-2">Change status</h2>
                @if ($next->isEmpty())
                    <p class="text-gray-500">This order is {{ strtolower($order->order_status->label()) }}; no further changes.</p>
                @else
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-2" x-data="{ s: '{{ $next->first()->value }}' }">
                        @csrf
                        <select name="status" x-model="s" class="w-full border-gray-300 rounded">
                            @foreach ($next as $status)<option value="{{ $status->value }}">{{ $status->label() }}</option>@endforeach
                        </select>
                        <input type="text" name="tracking_number" maxlength="100" value="{{ $order->tracking_number }}" placeholder="Tracking number (optional)" x-show="s === 'shipped'" class="w-full border-gray-300 rounded">
                        <textarea name="notes" rows="2" maxlength="1000" placeholder="Internal note (optional)" class="w-full border-gray-300 rounded"></textarea>
                        <button class="bg-gray-900 text-white px-3 py-2 rounded w-full">Update status</button>
                        <p class="text-xs text-gray-500">The customer is emailed. Shipping deducts stock; cancelling releases the reserved stock.</p>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-admin-layout>
