<x-admin-layout :title="$customer->name">
    <a href="{{ route('admin.customers.index') }}" class="adm-link text-sm inline-flex items-center gap-1"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All customers</a>
    <div class="adm-card p-4 text-sm my-4 space-y-0.5">
        <div>{{ $customer->email }}</div><div>{{ $customer->phone ?: 'No phone saved' }}</div>
        <div class="text-gray-500">Joined {{ $customer->created_at?->format('d M Y') }}</div>
    </div>
    <div class="adm-card overflow-x-auto">
        <table class="adm-table">
            <thead><tr><th>Order</th><th>Total</th><th>Status</th><th>Placed</th></tr></thead>
            <tbody>
                @forelse ($orders as $o)
                    <tr>
                        <td><a class="adm-link" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_number }}</a></td>
                        <td>{{ \App\Support\Money::format($o->total_minor) }}</td>
                        <td><x-admin.order-status :status="$o->order_status" /></td>
                        <td>{{ $o->created_at->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-gray-500">No orders.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
