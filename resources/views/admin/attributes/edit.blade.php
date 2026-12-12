<x-admin-layout title="Edit attribute">
    <form method="POST" action="{{ route('admin.attributes.update', $attribute) }}" class="bg-white rounded shadow-sm p-6">
        @method('PUT')
        @include('admin.attributes._form')
    </form>
</x-admin-layout>
