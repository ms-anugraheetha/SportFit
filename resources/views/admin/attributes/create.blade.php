<x-admin-layout title="New attribute">
    <form method="POST" action="{{ route('admin.attributes.store') }}" class="bg-white rounded shadow-sm p-6">
        @include('admin.attributes._form')
    </form>
</x-admin-layout>
