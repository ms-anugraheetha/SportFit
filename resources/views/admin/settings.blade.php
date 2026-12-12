<x-admin-layout title="Settings">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="bg-white rounded shadow-sm p-6 max-w-xl space-y-4">
        @csrf @method('PUT')
        <div>
            <label class="block text-sm font-medium" for="staff_order_email">New-order notification email</label>
            <input id="staff_order_email" name="staff_order_email" type="email" value="{{ old('staff_order_email', $staffEmail) }}" class="mt-1 w-full border-gray-300 rounded">
            <p class="text-xs text-gray-500 mt-1">New orders are emailed here. Leave empty to use the Owner's login email ({{ $fallbackEmail ?? 'none yet' }}).</p>
        </div>
        <div>
            <label class="block text-sm font-medium" for="max_product_images">Maximum images per product</label>
            <input id="max_product_images" name="max_product_images" type="number" min="1" max="30" value="{{ old('max_product_images', $maxImages) }}" class="mt-1 w-24 border-gray-300 rounded">
        </div>
        <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded">Save</button>
    </form>
</x-admin-layout>
