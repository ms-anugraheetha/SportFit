<x-admin-layout title="New banner">
    <form method="POST" action="{{ route('admin.banners.store') }}" enctype="multipart/form-data" class="bg-white rounded shadow-sm p-6">
        @include('admin.banners._form')
    </form>
</x-admin-layout>
