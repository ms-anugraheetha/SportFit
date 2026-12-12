<x-admin-layout title="New product">
    <form method="POST" action="{{ route('admin.products.store') }}" class="bg-white rounded shadow-sm p-6">
        @include('admin.products._form')
    </form>
    <p class="text-sm text-gray-500 mt-3">You can add variations (price, SKU, stock) and images after saving.</p>
</x-admin-layout>
