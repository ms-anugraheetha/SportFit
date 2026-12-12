<x-admin-layout :title="$customer->name">
    <a href="{{ route('admin.customers.index') }}" class="text-blue-600 text-sm">← All customers</a>
    <div class="bg-white rounded shadow-sm p-4 text-sm my-4">
        <div>{{ $customer->email }}</div><div>{{ $customer->phone ?: 'No phone saved' }}</div>
        <div class="text-gray-500">Joined {{ $customer->created_at?->format('d M Y') }}</div>
    </div>
    <div class="bg-white rounded shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b"><tr><th class="p-3">Order</th><th class="p-3">Total</th><th class="p-3">Status</th><th class="p-3">Placed</th></tr></thead>
            <tbody>
                @forelse ($orders as $o)
                    <tr class="border-b last:border-0">
                        <td class="p-3"><a class="text-blue-600" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_number }}</a></td>
                        <td class="p-3">{{ \App\Support\Money::format($o->total_minor) }}</td>
                        <td class="p-3">{{ $o->order_status->label() }}</td>
                        <td class="p-3">{{ $o->created_at->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-gray-500">No orders.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
