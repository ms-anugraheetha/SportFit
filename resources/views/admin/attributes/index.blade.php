<x-admin-layout title="Attributes">
    <x-slot name="actions"><a href="{{ route('admin.attributes.create') }}" class="adm-btn adm-btn-primary">New attribute</a></x-slot>

    <p class="text-gray-600 mb-4 text-sm">Attributes such as Size, Colour or Weight are used to define product variations.</p>

    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead>
                <tr><th>Attribute</th><th>Values</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($attributes as $attribute)
                    <tr class="align-top">
                        <td data-label="Attribute" class="font-medium">{{ $attribute->name }} <span class="text-gray-400" dir="rtl">{{ $attribute->name_ar }}</span></td>
                        <td data-label="Values">
                            @foreach ($attribute->values as $value)
                                <span class="inline-block bg-gray-100 rounded px-2 py-0.5 me-1 mb-1">{{ $value->value }}@if ($value->value_ar) · <span dir="rtl">{{ $value->value_ar }}</span>@endif</span>
                            @endforeach
                        </td>
                        <td data-label="" class="text-end">
                            <x-admin.row-actions label="Actions for {{ $attribute->name }}">
                                <a href="{{ route('admin.attributes.edit', $attribute) }}" class="adm-menu-item" role="menuitem">Edit</a>
                                <form method="POST" action="{{ route('admin.attributes.destroy', $attribute) }}" onsubmit="return confirm('Delete this attribute and its values?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="adm-menu-item text-brand-dark" role="menuitem">Delete</button>
                                </form>
                            </x-admin.row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="p-6 text-center text-gray-500">No attributes yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-admin-layout>
