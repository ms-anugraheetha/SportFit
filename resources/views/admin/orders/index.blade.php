<x-admin-layout title="Orders">
    <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap gap-2 mb-4">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Order no., name, email or phone…" class="border-gray-300 rounded text-sm w-64">
        <select name="status" class="border-gray-300 rounded text-sm">
            <option value="">Any status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="border-gray-300 rounded text-sm" title="From">
        <input type="date" name="to" value="{{ request('to') }}" class="border-gray-300 rounded text-sm" title="To">
        <button type="submit" class="bg-gray-200 px-3 py-2 rounded text-sm">Filter</button>
    </form>

    <div class="bg-white rounded shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b">
                <tr><th class="p-3">Order</th><th class="p-3">Customer</th><th class="p-3">Area</th><th class="p-3">Total</th><th class="p-3">Status</th><th class="p-3">Placed</th></tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="border-b last:border-0 hover:bg-gray-50">
                        <td class="p-3"><a class="text-blue-600" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                        <td class="p-3">{{ $order->shipping_full_name }}<div class="text-xs text-gray-500">{{ $order->email }}</div></td>
                        <td class="p-3">{{ $order->shipping_city }}</td>
                        <td class="p-3 whitespace-nowrap">{{ \App\Support\Money::format($order->total_minor) }}</td>
                        <td class="p-3">{{ $order->order_status->label() }}</td>
                        <td class="p-3 whitespace-nowrap">{{ $order->created_at->timezone(config('sportfit.display_timezone'))->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-gray-500">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</x-admin-layout>
