<x-admin-layout title="Enquiries">
    <form method="GET" class="adm-card p-3 mb-4 flex flex-wrap items-center gap-2 text-sm">
        <select name="status" class="adm-input" aria-label="Status">
            <option value="">Any status</option>
            @foreach (\App\Models\Enquiry::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach
        </select>
        <select name="type" class="adm-input" aria-label="Type">
            <option value="">Enquiries and callbacks</option>
            <option value="callback" @selected(request('type') === 'callback')>Callbacks</option>
            <option value="general" @selected(request('type') === 'general')>General</option>
            <option value="quote" @selected(request('type') === 'quote')>Quote requests</option>
        </select>
        <button class="adm-btn adm-btn-secondary">Filter</button>
    </form>
    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead><tr><th>Received</th><th>Type</th><th>Name</th><th>Phone</th><th>Product</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($enquiries as $e)
                    <tr>
                        <td data-label="Received" class="whitespace-nowrap"><a class="adm-link" href="{{ route('admin.enquiries.show', $e) }}">{{ $e->created_at->timezone(config('sportfit.display_timezone'))->format('d M H:i') }}</a></td>
                        <td data-label="Type">{{ $e->type_label }}</td>
                        <td data-label="Name">{{ $e->name }}</td><td data-label="Phone" dir="ltr">{{ $e->phone }}</td>
                        <td data-label="Product">{{ $e->product?->name }}</td>
                        <td data-label="Status"><span class="adm-badge {{ $e->status === 'new' ? 'adm-badge-ink' : ($e->status === 'contacted' ? 'adm-badge-warn' : 'adm-badge-muted') }}">{{ ucfirst($e->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-gray-500">No enquiries.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $enquiries->links() }}</div>
</x-admin-layout>
