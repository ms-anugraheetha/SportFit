<x-admin-layout title="Dashboard">
    <p class="text-gray-600 mb-6">Signed in as {{ Auth::user()->name }} ({{ Auth::user()->role->label() }}).</p>

    @can('manage-catalogue')
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <a href="{{ route('admin.products.index') }}" class="bg-white rounded shadow-sm p-4 block hover:shadow">
                <div class="text-3xl font-semibold">{{ $stats['products'] }}</div>
                <div class="text-sm text-gray-500">Products</div>
            </a>
            <a href="{{ route('admin.categories.index') }}" class="bg-white rounded shadow-sm p-4 block hover:shadow">
                <div class="text-3xl font-semibold">{{ $stats['categories'] }}</div>
                <div class="text-sm text-gray-500">Categories</div>
            </a>
            <a href="{{ route('admin.products.index', ['stock' => 'low']) }}" class="bg-white rounded shadow-sm p-4 block hover:shadow">
                <div class="text-3xl font-semibold text-amber-600">{{ $stats['low_stock'] }}</div>
                <div class="text-sm text-gray-500">Low-stock variations</div>
            </a>
            <a href="{{ route('admin.products.index', ['stock' => 'out']) }}" class="bg-white rounded shadow-sm p-4 block hover:shadow">
                <div class="text-3xl font-semibold text-red-600">{{ $stats['out_of_stock'] }}</div>
                <div class="text-sm text-gray-500">Out-of-stock variations</div>
            </a>
        </div>
    @else
        <p class="text-gray-500">Order screens arrive in a later step.</p>
    @endcan
</x-admin-layout>
