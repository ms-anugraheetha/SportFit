<x-admin-layout title="Categories">
    <x-slot name="actions"><a href="{{ route('admin.categories.create') }}" class="adm-btn adm-btn-primary">New category</a></x-slot>

    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Arabic</th>
                    <th>Products</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td data-label="Name" class="font-medium">{{ $category->name }}</td>
                        <td data-label="Arabic" dir="rtl">{{ $category->name_ar }}</td>
                        <td data-label="Products">{{ $category->products_count }}</td>
                        <td data-label="Order">{{ $category->sort_order }}</td>
                        <td data-label="Status">
                            <span class="adm-badge {{ $category->status ? 'adm-badge-ok' : 'adm-badge-muted' }}">
                                {{ $category->status ? 'Active' : 'Hidden' }}
                            </span>
                        </td>
                        <td data-label="" class="text-end">
                            <x-admin.row-actions label="Actions for {{ $category->name }}">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="adm-menu-item" role="menuitem">Edit</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="adm-menu-item text-brand-dark" role="menuitem">Delete</button>
                                </form>
                            </x-admin.row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-gray-500">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
