<x-admin-layout title="Products">
    <x-slot name="actions"><a href="{{ route('admin.products.create') }}" class="adm-btn adm-btn-primary">New product</a></x-slot>

    <div class="mb-4">
        <form method="GET" action="{{ route('admin.products.index') }}" role="search" class="adm-card p-3 flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or SKU…" class="adm-input text-sm w-full sm:w-64" aria-label="Search products">
            <select name="category" class="adm-input text-sm" aria-label="Category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="stock" class="adm-input text-sm" aria-label="Stock level">
                <option value="">Any stock</option>
                <option value="low" @selected(request('stock') === 'low')>Low stock</option>
                <option value="out" @selected(request('stock') === 'out')>Out of stock</option>
            </select>
            <button type="submit" class="adm-btn adm-btn-secondary">Filter</button>
            @if (request()->hasAny(['q', 'category', 'stock']))<a href="{{ route('admin.products.index') }}" class="adm-link text-sm px-2">Clear</a>@endif
        </form>
    </div>

    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead>
                <tr>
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
                        <td data-label="" class="w-14">
                            @if ($product->primary_image)
                                <img src="{{ $product->primary_image->url }}" alt="" class="w-12 h-12 object-cover rounded">
                            @else
                                <div class="w-12 h-12 bg-gray-100 rounded"></div>
                            @endif
                        </td>
                        <td data-label="Product">
                            <a href="{{ route('admin.products.edit', $product) }}" class="font-medium adm-link">{{ $product->name }}</a>
                            @if ($product->name_ar)<div class="text-gray-500" dir="rtl">{{ $product->name_ar }}</div>@endif
                        </td>
                        <td data-label="Category">{{ $product->category?->name }}</td>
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
                            @if ($product->is_hidden)
                                <span class="adm-badge adm-badge-muted">Hidden</span>
                            @elseif (! $product->is_available)
                                <span class="adm-badge adm-badge-muted">Unavailable</span>
                            @else
                                <span class="adm-badge adm-badge-ok">Live</span>
                            @endif
                        </td>
                        <td data-label="" class="text-end">
                            <x-admin.row-actions label="Actions for {{ $product->name }}">
                                <a href="{{ route('admin.products.edit', $product) }}" class="adm-menu-item" role="menuitem">Edit</a>
                                <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="adm-menu-item text-brand-dark" role="menuitem">Delete</button>
                                </form>
                            </x-admin.row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-6 text-center text-gray-500">No products found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $products->links() }}</div>
</x-admin-layout>
