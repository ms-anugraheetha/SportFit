<x-admin-layout title="Products">
    <div class="flex flex-wrap items-end gap-3 mb-4">
        <a href="{{ route('admin.products.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded">New product</a>

        <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap gap-2 ms-auto">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name or SKU…" class="border-gray-300 rounded text-sm">
            <select name="category" class="border-gray-300 rounded text-sm">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="stock" class="border-gray-300 rounded text-sm">
                <option value="">Any stock</option>
                <option value="low" @selected(request('stock') === 'low')>Low stock</option>
                <option value="out" @selected(request('stock') === 'out')>Out of stock</option>
            </select>
            <button type="submit" class="bg-gray-200 px-3 py-2 rounded text-sm">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b">
                <tr>
                    <th class="p-3"></th>
                    <th class="p-3">Product</th>
                    <th class="p-3">Category</th>
                    <th class="p-3">Variations</th>
                    <th class="p-3">Price</th>
                    <th class="p-3">Stock</th>
                    <th class="p-3">Status</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    @php
                        $variants = $product->variants;
                        $stock = $variants->sum('available_quantity');
                        $low = $variants->contains(fn ($v) => $v->is_low_stock);
                    @endphp
                    <tr class="border-b last:border-0">
                        <td class="p-3 w-14">
                            @if ($product->primary_image)
                                <img src="{{ $product->primary_image->url }}" alt="" class="w-12 h-12 object-cover rounded">
                            @else
                                <div class="w-12 h-12 bg-gray-100 rounded"></div>
                            @endif
                        </td>
                        <td class="p-3">
                            <a href="{{ route('admin.products.edit', $product) }}" class="font-medium text-blue-700">{{ $product->name }}</a>
                            @if ($product->name_ar)<div class="text-gray-500" dir="rtl">{{ $product->name_ar }}</div>@endif
                        </td>
                        <td class="p-3">{{ $product->category?->name }}</td>
                        <td class="p-3">{{ $variants->count() }}</td>
                        <td class="p-3 whitespace-nowrap">
                            @if ($variants->isNotEmpty())
                                {{ \App\Support\Money::format($variants->min('price_minor')) }}
                                @if ($variants->min('price_minor') !== $variants->max('price_minor'))
                                    – {{ \App\Support\Money::format($variants->max('price_minor'), false) }}
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td class="p-3">
                            {{ $stock }}
                            @if ($variants->isEmpty() || $stock === 0)
                                <span class="ms-1 px-2 py-0.5 rounded text-xs bg-red-100 text-red-800">Out</span>
                            @elseif ($low)
                                <span class="ms-1 px-2 py-0.5 rounded text-xs bg-amber-100 text-amber-800">Low</span>
                            @endif
                        </td>
                        <td class="p-3">
                            @if ($product->is_hidden)
                                <span class="px-2 py-0.5 rounded text-xs bg-gray-200 text-gray-600">Hidden</span>
                            @elseif (! $product->is_available)
                                <span class="px-2 py-0.5 rounded text-xs bg-gray-200 text-gray-600">Unavailable</span>
                            @else
                                <span class="px-2 py-0.5 rounded text-xs bg-green-100 text-green-800">Live</span>
                            @endif
                        </td>
                        <td class="p-3 text-end whitespace-nowrap">
                            <a href="{{ route('admin.products.edit', $product) }}" class="text-blue-600">Edit</a>
                            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="inline" onsubmit="return confirm('Delete this product?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 ms-3">Delete</button>
                            </form>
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
