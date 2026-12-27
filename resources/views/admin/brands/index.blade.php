<x-admin-layout title="Brands">
    <x-slot name="actions"><a href="{{ route('admin.brands.create') }}" class="adm-btn adm-btn-primary">New brand</a></x-slot>

    <p class="text-gray-600 mb-4 text-sm">Choose a brand on each product. The shop shows the Brand filter once a visible product has a brand.</p>

    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead>
                <tr><th>Brand</th><th>Arabic name</th><th>Products</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($brands as $brand)
                    <tr>
                        <td data-label="Brand" class="font-medium">{{ $brand->name }}</td>
                        <td data-label="Arabic name"><span dir="rtl" lang="ar">{{ $brand->name_ar ?: '—' }}</span></td>
                        <td data-label="Products">{{ $brand->products_count }}</td>
                        <td data-label="" class="text-end">
                            <x-admin.row-actions label="Actions for {{ $brand->name }}">
                                <a href="{{ route('admin.brands.edit', $brand) }}" class="adm-menu-item" role="menuitem">Edit</a>
                                <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" onsubmit="return confirm('Delete this brand?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="adm-menu-item text-brand-dark" role="menuitem">Delete</button>
                                </form>
                            </x-admin.row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-gray-500">No brands yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
