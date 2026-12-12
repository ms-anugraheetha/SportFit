<x-admin-layout title="Edit category">
    <x-slot name="actions"><a href="{{ route('admin.categories.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All categories</a></x-slot>
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="adm-card p-5 md:p-6" enctype="multipart/form-data">
        @method('PUT')
        @include('admin.categories._form')
    </form>
</x-admin-layout>
