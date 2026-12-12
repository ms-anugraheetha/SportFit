<x-admin-layout title="Edit attribute">
    <x-slot name="actions"><a href="{{ route('admin.attributes.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All attributes</a></x-slot>
    <form method="POST" action="{{ route('admin.attributes.update', $attribute) }}" class="adm-card p-5 md:p-6">
        @method('PUT')
        @include('admin.attributes._form')
    </form>
</x-admin-layout>
