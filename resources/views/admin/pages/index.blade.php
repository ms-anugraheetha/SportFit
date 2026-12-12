<x-admin-layout title="Support pages">
    <p class="text-sm text-gray-600 mb-4">These pages appear in the store footer once they are published. Write the text in English and Arabic; Arabic pages fall back to English when the Arabic is empty.</p>
    <div class="bg-white rounded shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b"><tr><th class="p-3">Page</th><th class="p-3">Status</th><th class="p-3">Updated</th><th class="p-3"></th></tr></thead>
            <tbody>
                @foreach ($pages as $page)
                    <tr class="border-b last:border-0">
                        <td class="p-3 font-medium">{{ $page->title }}</td>
                        <td class="p-3">{{ $page->status === 'published' ? 'Published' : 'Draft (hidden)' }}</td>
                        <td class="p-3">{{ $page->updated_at?->timezone(config('sportfit.display_timezone'))->format('d M Y H:i') }}</td>
                        <td class="p-3 text-right"><a class="text-blue-600" href="{{ route('admin.pages.edit', $page) }}">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin-layout>
