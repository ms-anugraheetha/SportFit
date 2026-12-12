<x-admin-layout title="Customers">
    <form method="GET" class="mb-4"><input type="text" name="q" value="{{ request('q') }}" placeholder="Name, email or phone…" class="border-gray-300 rounded text-sm w-64"> <button class="bg-gray-200 px-3 py-2 rounded text-sm">Search</button></form>
    <div class="bg-white rounded shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b"><tr><th class="p-3">Name</th><th class="p-3">Email</th><th class="p-3">Phone</th><th class="p-3">Orders</th><th class="p-3">Joined</th></tr></thead>
            <tbody>
                @forelse ($customers as $c)
                    <tr class="border-b last:border-0">
                        <td class="p-3"><a class="text-blue-600" href="{{ route('admin.customers.show', $c) }}">{{ $c->name }}</a></td>
                        <td class="p-3">{{ $c->email }}</td><td class="p-3">{{ $c->phone }}</td>
                        <td class="p-3">{{ $c->orders_count }}</td><td class="p-3">{{ $c->created_at?->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-gray-500">No customers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
</x-admin-layout>
