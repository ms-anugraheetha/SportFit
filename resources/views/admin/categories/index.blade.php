<x-admin-layout title="Categories">
    <div class="mb-4">
        <a href="{{ route('admin.categories.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded inline-block">New category</a>
    </div>

    <div class="bg-white rounded shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b">
                <tr>
                    <th class="p-3">Name</th>
                    <th class="p-3">Arabic</th>
                    <th class="p-3">Products</th>
                    <th class="p-3">Order</th>
                    <th class="p-3">Status</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr class="border-b last:border-0">
                        <td class="p-3 font-medium">{{ $category->name }}</td>
                        <td class="p-3" dir="rtl">{{ $category->name_ar }}</td>
                        <td class="p-3">{{ $category->products_count }}</td>
                        <td class="p-3">{{ $category->sort_order }}</td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded text-xs {{ $category->status ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-600' }}">
                                {{ $category->status ? 'Active' : 'Hidden' }}
                            </span>
                        </td>
                        <td class="p-3 text-end whitespace-nowrap">
                            <a href="{{ route('admin.categories.edit', $category) }}" class="text-blue-600">Edit</a>
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Delete this category?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 ms-3">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-gray-500">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
