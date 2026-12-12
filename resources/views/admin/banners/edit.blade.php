<x-admin-layout title="Edit banner">
    <form method="POST" action="{{ route('admin.banners.update', $banner) }}" enctype="multipart/form-data" class="bg-white rounded shadow-sm p-6">
        @method('PUT')
        @include('admin.banners._form')
    </form>
</x-admin-layout>
