<x-admin-layout title="Attributes">
    <p class="text-gray-600 mb-4 text-sm">Attributes such as Size, Colour or Weight are used to define product variations.</p>
    <div class="mb-4">
        <a href="{{ route('admin.attributes.create') }}" class="bg-gray-900 text-white px-4 py-2 rounded inline-block">New attribute</a>
    </div>

    <div class="bg-white rounded shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-gray-500 border-b">
                <tr><th class="p-3">Attribute</th><th class="p-3">Values</th><th class="p-3"></th></tr>
            </thead>
            <tbody>
                @forelse ($attributes as $attribute)
                    <tr class="border-b last:border-0 align-top">
                        <td class="p-3 font-medium">{{ $attribute->name }} <span class="text-gray-400" dir="rtl">{{ $attribute->name_ar }}</span></td>
                        <td class="p-3">
                            @foreach ($attribute->values as $value)
                                <span class="inline-block bg-gray-100 rounded px-2 py-0.5 me-1 mb-1">{{ $value->value }}@if ($value->value_ar) · <span dir="rtl">{{ $value->value_ar }}</span>@endif</span>
                            @endforeach
                        </td>
                        <td class="p-3 text-end whitespace-nowrap">
                            <a href="{{ route('admin.attributes.edit', $attribute) }}" class="text-blue-600">Edit</a>
                            <form method="POST" action="{{ route('admin.attributes.destroy', $attribute) }}" class="inline" onsubmit="return confirm('Delete this attribute and its values?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600 ms-3">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="p-6 text-center text-gray-500">No attributes yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
