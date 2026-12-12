<x-admin-layout title="Enquiries">
    <form method="GET" class="flex gap-2 mb-4 text-sm">
        <select name="status" class="border-gray-300 rounded">
            <option value="">Any status</option>
            @foreach (\App\Models\Enquiry::STATUSES as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach
        </select>
        <select name="type" class="border-gray-300 rounded">
            <option value="">Enquiries and callbacks</option>
            <option value="callback" @selected(request('type') === 'callback')>Callbacks</option>
            <option value="general" @selected(request('type') === 'general')>General</option>
            <option value="quote" @selected(request('type') === 'quote')>Quote requests</option>
        </select>
        <button class="bg-gray-200 px-3 py-2 rounded">Filter</button>
    </form>
    <div class="bg-white rounded shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b"><tr><th class="p-3">Received</th><th class="p-3">Type</th><th class="p-3">Name</th><th class="p-3">Phone</th><th class="p-3">Product</th><th class="p-3">Status</th></tr></thead>
            <tbody>
                @forelse ($enquiries as $e)
                    <tr class="border-b last:border-0 hover:bg-gray-50">
                        <td class="p-3 whitespace-nowrap"><a class="text-blue-600" href="{{ route('admin.enquiries.show', $e) }}">{{ $e->created_at->timezone(config('sportfit.display_timezone'))->format('d M H:i') }}</a></td>
                        <td class="p-3">{{ $e->type_label }}</td>
                        <td class="p-3">{{ $e->name }}</td><td class="p-3" dir="ltr">{{ $e->phone }}</td>
                        <td class="p-3">{{ $e->product?->name }}</td>
                        <td class="p-3 {{ $e->status === 'new' ? 'font-semibold text-blue-700' : '' }}">{{ ucfirst($e->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-gray-500">No enquiries.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $enquiries->links() }}</div>
</x-admin-layout>
