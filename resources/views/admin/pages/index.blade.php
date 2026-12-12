<x-admin-layout title="Support pages">
    <p class="text-sm text-gray-600 mb-4">These pages appear in the store footer once they are published. Write the text in English and Arabic; Arabic pages fall back to English when the Arabic is empty.</p>
    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead><tr><th>Page</th><th>Status</th><th>Updated</th><th></th></tr></thead>
            <tbody>
                @foreach ($pages as $page)
                    <tr>
                        <td data-label="Page" class="font-medium">{{ $page->title }}</td>
                        <td data-label="Status">{{ $page->status === 'published' ? 'Published' : 'Draft (hidden)' }}</td>
                        <td data-label="Updated">{{ $page->updated_at?->timezone(config('sportfit.display_timezone'))->format('d M Y H:i') }}</td>
                        <td data-label="" class="text-end"><a class="adm-link" href="{{ route('admin.pages.edit', $page) }}">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin-layout>
