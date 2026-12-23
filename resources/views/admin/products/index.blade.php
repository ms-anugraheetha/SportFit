<x-admin-layout title="Products">
    <x-slot name="actions">
        <a href="{{ route('admin.product-imports.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="upload" class="w-4 h-4" /> Import</a>
        <a href="{{ route('admin.products.export', 'xlsx') }}" class="adm-btn adm-btn-secondary" title="Download every product as an Excel file in the import format"><x-icon name="download" class="w-4 h-4" /> Export</a>
        <a href="{{ route('admin.products.create') }}" class="adm-btn adm-btn-primary">New product</a>
    </x-slot>

    @php $deleted = $status === 'deleted'; @endphp

    <div class="mb-4">
        <form method="GET" action="{{ route('admin.products.index') }}" role="search" class="adm-card p-3 flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or SKU…" class="adm-input text-sm w-full sm:w-64" aria-label="Search products">
            <select name="category" class="adm-input text-sm" aria-label="Category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                    @foreach ($category->children as $child)
                        <option value="{{ $child->id }}" @selected(request('category') == $child->id)>&nbsp;&nbsp;&nbsp;↳ {{ $child->name }}</option>
                    @endforeach
                @endforeach
            </select>
            <select name="status" class="adm-input text-sm" aria-label="Status">
                <option value="">Any status</option>
                <option value="live" @selected($status === 'live')>Live</option>
                <option value="hidden" @selected($status === 'hidden')>Hidden</option>
                <option value="unavailable" @selected($status === 'unavailable')>Unavailable</option>
                <option value="deleted" @selected($deleted)>Deleted</option>
            </select>
            <select name="stock" class="adm-input text-sm" aria-label="Stock level">
                <option value="">Any stock</option>
                <option value="low" @selected(request('stock') === 'low')>Low stock</option>
                <option value="out" @selected(request('stock') === 'out')>Out of stock</option>
            </select>
            <button type="submit" class="adm-btn adm-btn-secondary">Filter</button>
            @if (request()->hasAny(['q', 'category', 'stock', 'status']))<a href="{{ route('admin.products.index') }}" class="adm-link text-sm px-2">Clear</a>@endif
        </form>
    </div>

    {{-- Bulk actions. The row checkboxes belong to this form through form="bulk-form" (the table holds other forms). --}}
    <form id="bulk-form" method="POST" action="{{ route('admin.products.bulk') }}" class="mb-3 flex flex-wrap items-center gap-2"
          x-data="{ count: 0, sync() { this.count = document.querySelectorAll('input[form=bulk-form][name=\'ids[]\']:checked').length } }"
          @change.window="sync()"
          @submit="if (! count) { $event.preventDefault(); return } if ($refs.action.value === 'delete' && ! confirm('Delete the ticked products? You can restore them later.')) $event.preventDefault()">
        @csrf
        <label for="bulk-action" class="text-sm text-gray-600"><span x-text="count">0</span> selected</label>
        <select id="bulk-action" name="action" x-ref="action" class="adm-input text-sm" required>
            @if ($deleted)
                <option value="restore">Restore</option>
            @else
                <option value="show">Show in store</option>
                <option value="hide">Hide from store</option>
                <option value="available">Mark available</option>
                <option value="unavailable">Mark unavailable</option>
                <option value="delete">Delete</option>
            @endif
        </select>
        <button type="submit" class="adm-btn adm-btn-secondary adm-btn-sm" :disabled="! count">Apply</button>
    </form>

    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead>
                <tr>
                    <th class="w-10">
                        <input type="checkbox" class="adm-check w-5 h-5" aria-label="Select all products on this page" x-data
                               @change="document.querySelectorAll('input[form=bulk-form][name=\'ids[]\']').forEach(box => box.checked = $event.target.checked); window.dispatchEvent(new Event('change'))">
                    </th>
                    <th></th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Variations</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php
                        $variants = $product->variants;
                        $stock = $variants->sum('available_quantity');
                        $low = $variants->contains(fn ($v) => $v->is_low_stock);
                    @endphp
                    <tr>
                        <td data-label="Select">
                            <input type="checkbox" name="ids[]" value="{{ $product->id }}" form="bulk-form" class="adm-check w-5 h-5" aria-label="Select {{ $product->name }}">
                        </td>
                        <td data-label="" class="w-14">
                            @if ($product->primary_image)
                                <img src="{{ $product->primary_image->url }}" alt="" class="w-12 h-12 object-cover rounded" loading="lazy" width="48" height="48">
                            @else
                                <div class="w-12 h-12 bg-gray-100 rounded"></div>
                            @endif
                        </td>
                        <td data-label="Product">
                            @if ($deleted)
                                <span class="font-medium">{{ $product->name }}</span>
                            @else
                                <a href="{{ route('admin.products.edit', $product) }}" class="font-medium adm-link">{{ $product->name }}</a>
                            @endif
                            @if ($product->name_ar)<div class="text-gray-500" dir="rtl" lang="ar">{{ $product->name_ar }}</div>@endif
                        </td>
                        <td data-label="Category">{{ $product->category?->full_name }}</td>
                        <td data-label="Variations">{{ $variants->count() }}</td>
                        <td data-label="Price" class="whitespace-nowrap">
                            @if ($variants->isNotEmpty())
                                {{ \App\Support\Money::format($variants->min('price_minor')) }}
                                @if ($variants->min('price_minor') !== $variants->max('price_minor'))
                                    – {{ \App\Support\Money::format($variants->max('price_minor'), false) }}
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td data-label="Stock">
                            {{ $stock }}
                            @if ($variants->isEmpty() || $stock === 0)
                                <span class="ms-1 adm-badge adm-badge-bad">Out</span>
                            @elseif ($low)
                                <span class="ms-1 adm-badge adm-badge-warn">Low</span>
                            @endif
                        </td>
                        <td data-label="Status">
                            @if ($product->trashed())
                                <span class="adm-badge adm-badge-bad">Deleted</span>
                            @elseif ($product->is_hidden)
                                <span class="adm-badge adm-badge-muted">Hidden</span>
                            @elseif (! $product->is_available)
                                <span class="adm-badge adm-badge-muted">Unavailable</span>
                            @else
                                <span class="adm-badge adm-badge-ok">Live</span>
                            @endif
                        </td>
                        <td data-label="" class="text-end">
                            <x-admin.row-actions label="Actions for {{ $product->name }}">
                                @if ($product->trashed())
                                    <form method="POST" action="{{ route('admin.products.restore', $product->id) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="adm-menu-item" role="menuitem">Restore</button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.products.show', $product) }}" class="adm-menu-item" role="menuitem">View</a>
                                    <a href="{{ route('admin.products.edit', $product) }}" class="adm-menu-item" role="menuitem">Edit</a>
                                    <form method="POST" action="{{ route('admin.products.visibility', $product) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="field" value="is_hidden">
                                        <input type="hidden" name="value" value="{{ $product->is_hidden ? 0 : 1 }}">
                                        <button type="submit" class="adm-menu-item" role="menuitem">{{ $product->is_hidden ? 'Show in store' : 'Hide from store' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.products.visibility', $product) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="field" value="is_available">
                                        <input type="hidden" name="value" value="{{ $product->is_available ? 0 : 1 }}">
                                        <button type="submit" class="adm-menu-item" role="menuitem">{{ $product->is_available ? 'Mark unavailable' : 'Mark available' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product? You can restore it later.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="adm-menu-item text-brand-dark" role="menuitem">Delete</button>
                                    </form>
                                @endif
                            </x-admin.row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="p-6 text-center text-gray-500">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $products->links() }}</div>
</x-admin-layout>
