<x-admin-layout :title="'Edit '.$brand->name">
    <x-slot name="actions"><a href="{{ route('admin.brands.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All brands</a></x-slot>
    <form method="POST" action="{{ route('admin.brands.update', $brand) }}" class="adm-card p-5 md:p-6">
        @method('PUT')
        @include('admin.brands._form')
    </form>
</x-admin-layout>
