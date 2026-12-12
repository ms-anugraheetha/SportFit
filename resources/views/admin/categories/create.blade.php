<x-admin-layout title="New category">
    <form method="POST" action="{{ route('admin.categories.store') }}" class="bg-white rounded shadow-sm p-6" enctype="multipart/form-data">
        @include('admin.categories._form')
    </form>
</x-admin-layout>
