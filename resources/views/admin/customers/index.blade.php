<x-admin-layout title="Customers">
    <form method="GET" role="search" class="adm-card p-3 mb-4 flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, email or phone…" aria-label="Search customers" class="adm-input text-sm w-full sm:w-72">
        <button class="adm-btn adm-btn-secondary">Search</button>
        @if (request('q'))<a href="{{ route('admin.customers.index') }}" class="adm-link text-sm px-2">Clear</a>@endif
    </form>
    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Joined</th></tr></thead>
            <tbody>
                @forelse ($customers as $c)
                    <tr>
                        <td data-label="Name"><a class="adm-link" href="{{ route('admin.customers.show', $c) }}">{{ $c->name }}</a></td>
                        <td data-label="Email">{{ $c->email }}</td><td data-label="Phone">{{ $c->phone }}</td>
                        <td data-label="Orders">{{ $c->orders_count }}</td><td data-label="Joined">{{ $c->created_at?->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-gray-500">No customers yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
</x-admin-layout>
