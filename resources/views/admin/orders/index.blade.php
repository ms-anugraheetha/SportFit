<x-admin-layout title="Orders">
    <form method="GET" action="{{ route('admin.orders.index') }}" role="search" class="adm-card p-3 mb-4 flex flex-wrap items-center gap-2">
        <input type="text" name="q" aria-label="Search orders" value="{{ request('q') }}" placeholder="Order no., name, email or phone…" class="adm-input text-sm w-full sm:w-64">
        <select name="status" class="adm-input text-sm" aria-label="Status">
            <option value="">Any status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="adm-input text-sm" title="From" aria-label="From date">
        <input type="date" name="to" value="{{ request('to') }}" class="adm-input text-sm" title="To" aria-label="To date">
        <button type="submit" class="adm-btn adm-btn-secondary">Filter</button>
        @if (request()->hasAny(['q', 'status', 'from', 'to']))<a href="{{ route('admin.orders.index') }}" class="adm-link text-sm px-2">Clear</a>@endif
    </form>

    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead>
                <tr><th>Order</th><th>Customer</th><th>Area</th><th>Total</th><th>Status</th><th>Placed</th></tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td data-label="Order"><a class="adm-link" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                        <td data-label="Customer">{{ $order->shipping_full_name }}<div class="text-xs text-gray-500">{{ $order->email }}</div></td>
                        <td data-label="Area">{{ $order->shipping_city }}</td>
                        <td data-label="Total" class="whitespace-nowrap">{{ \App\Support\Money::format($order->total_minor) }}</td>
                        <td data-label="Status"><x-admin.order-status :status="$order->order_status" /></td>
                        <td data-label="Placed" class="whitespace-nowrap">{{ $order->created_at->timezone(config('sportfit.display_timezone'))->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-gray-500">No orders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</x-admin-layout>
