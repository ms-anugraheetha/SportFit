<x-admin-layout title="Delivery areas">
    <p class="text-sm text-gray-600 mb-4 max-w-3xl">Each area has its own delivery fee (in KWD). Customers see only active areas. The starting list must be checked by the business, and real fees set, before launch.</p>

    <div class="grid md:grid-cols-2 gap-4 mb-6">
        <form method="POST" action="{{ route('admin.areas.bulk') }}" class="adm-card p-4 flex flex-wrap items-end gap-2">
            @csrf
            <div>
                <label class="adm-label">Set one fee for a whole governorate</label>
                <select name="governorate" required class="mt-1 adm-input text-sm">
                    @foreach ($areas as $governorate => $list)<option>{{ $governorate }}</option>@endforeach
                </select>
            </div>
            <input name="fee" type="text" inputmode="decimal" required placeholder="0.000" class="w-24 adm-input text-sm">
            <button class="adm-btn adm-btn-primary text-sm">Apply</button>
        </form>

        <form method="POST" action="{{ route('admin.areas.store') }}" class="adm-card p-4 grid grid-cols-2 gap-2 text-sm">
            @csrf
            <input name="governorate" required list="governorates" placeholder="Governorate" class="adm-input">
            <datalist id="governorates">@foreach ($areas as $governorate => $list)<option value="{{ $governorate }}">@endforeach</datalist>
            <input name="governorate_ar" dir="rtl" placeholder="Governorate (Arabic)" class="adm-input">
            <input name="name" required placeholder="Area" class="adm-input">
            <input name="name_ar" dir="rtl" placeholder="Area (Arabic)" class="adm-input">
            <input name="fee" required inputmode="decimal" placeholder="Fee (KWD)" class="adm-input">
            <button class="adm-btn adm-btn-primary">Add area</button>
        </form>
    </div>

    @foreach ($areas as $governorate => $list)
        <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500 mt-6 mb-2">{{ $governorate }} <span class="text-gray-400 font-normal" dir="rtl">{{ $list->first()->governorate_ar }}</span></h2>
        <div class="adm-card overflow-x-auto">
            <table class="adm-table">
                <tbody>
                    @foreach ($list as $area)
                        <tr>
                            <td>{{ $area->name }} <span class="text-gray-400" dir="rtl">{{ $area->name_ar }}</span></td>
                            <td>
                                <form id="area-{{ $area->id }}" method="POST" action="{{ route('admin.areas.update', $area) }}" class="flex items-center gap-3">
                                    @csrf @method('PUT')
                                    <input name="fee" type="text" inputmode="decimal" value="{{ \App\Support\Money::toInput($area->fee_minor) }}" class="w-24 adm-input text-sm">
                                    <label class="inline-flex items-center gap-1">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" name="is_active" value="1" @checked($area->is_active) class="adm-check"> Active
                                    </label>
                                    <button class="adm-btn adm-btn-secondary adm-btn-sm">Save</button>
                                </form>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.areas.destroy', $area) }}" onsubmit="return confirm('Delete this area?')">
                                    @csrf @method('DELETE')
                                    <button class="adm-btn adm-btn-danger adm-btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
</x-admin-layout>
