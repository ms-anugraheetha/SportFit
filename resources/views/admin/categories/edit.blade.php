<x-admin-layout title="Edit category">
    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="bg-white rounded shadow-sm p-6" enctype="multipart/form-data">
        @method('PUT')
        @include('admin.categories._form')
    </form>
</x-admin-layout>
