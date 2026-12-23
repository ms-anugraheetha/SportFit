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
                    @foreach ([$category, ...$category->children] as $row)
                        @php $sub = $row->parent_id !== null; @endphp
                        <tr>
                            <td data-label="Name" class="font-medium">
                                @if ($sub)
                                    <span class="ps-6 inline-flex items-center gap-1.5 font-normal"><span class="text-gray-400" aria-hidden="true">↳</span>{{ $row->name }}</span>
                                    <span class="sr-only">(subcategory of {{ $category->name }})</span>
                                @else
                                    {{ $row->name }}
                                    @if ($row->children->isNotEmpty())<span class="adm-badge adm-badge-muted ms-1">{{ $row->children->count() }} sub</span>@endif
                                @endif
                            </td>
                            <td data-label="Arabic" dir="rtl">{{ $row->name_ar }}</td>
                            <td data-label="Products">
                                {{ $row->products_count }}
                                @if (! $sub && $row->children->isNotEmpty())
                                    <span class="text-xs text-gray-500">({{ $row->products_count + $row->children->sum('products_count') }} with subcategories)</span>
                                @endif
                            </td>
                            <td data-label="Order">{{ $row->sort_order }}</td>
                            <td data-label="Status">
                                @if ($sub && ! $category->status)
                                    <span class="adm-badge adm-badge-muted">Hidden (main category hidden)</span>
                                @else
                                    <span class="adm-badge {{ $row->status ? 'adm-badge-ok' : 'adm-badge-muted' }}">
                                        {{ $row->status ? 'Active' : 'Hidden' }}
                                    </span>
                                @endif
                            </td>
                            <td data-label="" class="text-end">
                                <x-admin.row-actions label="Actions for {{ $row->name }}">
                                    <a href="{{ route('admin.categories.edit', $row) }}" class="adm-menu-item" role="menuitem">Edit</a>
                                    @unless ($sub)
                                        <a href="{{ route('admin.categories.create', ['parent' => $row->id]) }}" class="adm-menu-item" role="menuitem">Add subcategory</a>
                                    @endunless
                                    <a href="{{ route('admin.products.index', ['category' => $row->id]) }}" class="adm-menu-item" role="menuitem">View products</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $row) }}" onsubmit="return confirm('Delete this category?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="adm-menu-item text-brand-dark" role="menuitem">Delete</button>
                                    </form>
                                </x-admin.row-actions>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-gray-500">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
