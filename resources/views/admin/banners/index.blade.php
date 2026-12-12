<x-admin-layout title="Homepage banners">
    <x-slot name="actions"><a href="{{ route('admin.banners.create') }}" class="adm-btn adm-btn-primary">New banner</a></x-slot>
    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead>
                <tr><th>Image</th><th>Title</th><th>Type</th><th>Order</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($banners as $banner)
                    <tr>
                        <td class="w-28 md:w-28" data-label="Image">@if ($banner->desktop_url)<img src="{{ $banner->desktop_url }}" alt="" class="h-12 rounded">@endif</td>
                        <td data-label="Title">{{ $banner->title }} <span class="text-gray-400" dir="rtl">{{ $banner->title_ar }}</span></td>
                        <td data-label="Type">{{ $banner->video ? 'Video' : 'Image' }}</td>
                        <td data-label="Order">{{ $banner->sort_order }}</td>
                        <td data-label="Status"><span class="adm-badge {{ $banner->is_active ? 'adm-badge-ok' : 'adm-badge-muted' }}">{{ $banner->is_active ? 'Active' : 'Off' }}</span></td>
                        <td data-label="" class="text-end">
                            <x-admin.row-actions label="Actions for {{ $banner->title ?: 'banner' }}">
                                <a href="{{ route('admin.banners.edit', $banner) }}" class="adm-menu-item" role="menuitem">Edit</a>
                                <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" onsubmit="return confirm('Delete this banner?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="adm-menu-item text-brand-dark" role="menuitem">Delete</button>
                                </form>
                            </x-admin.row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-6 text-center text-gray-500">No banners yet. The homepage shows a plain default heading.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
