<x-admin-layout title="Edit banner">
    <x-slot name="actions"><a href="{{ route('admin.banners.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All banners</a></x-slot>
    <form method="POST" action="{{ route('admin.banners.update', $banner) }}" enctype="multipart/form-data" class="adm-card p-5 md:p-6">
        @method('PUT')
        @include('admin.banners._form')
    </form>
</x-admin-layout>
