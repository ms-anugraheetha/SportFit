<x-admin-layout title="Homepage banners">
    <div class="mb-4">
        <a href="{{ route('admin.banners.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded inline-block">New banner</a>
    </div>
    <div class="bg-white rounded shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b">
                <tr><th class="p-3">Image</th><th class="p-3">Title</th><th class="p-3">Order</th><th class="p-3">Status</th><th class="p-3"></th></tr>
            </thead>
            <tbody>
                @forelse ($banners as $banner)
                    <tr class="border-b last:border-0">
                        <td class="p-3 w-28">@if ($banner->desktop_url)<img src="{{ $banner->desktop_url }}" alt="" class="h-12 rounded">@endif</td>
                        <td class="p-3">{{ $banner->title }} <span class="text-gray-400" dir="rtl">{{ $banner->title_ar }}</span></td>
                        <td class="p-3">{{ $banner->sort_order }}</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded text-xs {{ $banner->is_active ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600' }}">{{ $banner->is_active ? 'Active' : 'Off' }}</span></td>
                        <td class="p-3 text-end whitespace-nowrap">
                            <a href="{{ route('admin.banners.edit', $banner) }}" class="text-blue-600">Edit</a>
                            <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" class="inline" onsubmit="return confirm('Delete this banner?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 ms-3">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-6 text-center text-gray-500">No banners yet. The homepage shows a plain default heading.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
