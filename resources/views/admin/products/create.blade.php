<x-admin-layout title="New product">
    <x-slot name="actions"><a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All products</a></x-slot>
    <form method="POST" action="{{ route('admin.products.store') }}" class="adm-card p-5 md:p-6">
        @include('admin.products._form')
    </form>
    <p class="text-sm text-gray-500 mt-3">You can add variations (price, SKU, stock) and images after saving.</p>
</x-admin-layout>
