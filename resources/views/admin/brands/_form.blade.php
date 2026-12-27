@csrf
<div class="grid md:grid-cols-2 gap-4">
    <div>
        <label class="adm-label" for="name">Name (English)</label>
        <input id="name" name="name" type="text" maxlength="100" value="{{ old('name', $brand->name) }}" required class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="name_ar">Name (Arabic) <span class="text-gray-400">(optional)</span></label>
        <input id="name_ar" name="name_ar" type="text" dir="rtl" maxlength="100" value="{{ old('name_ar', $brand->name_ar) }}" class="mt-1 w-full adm-input">
        <p class="adm-help">Blank: the English name is shown on the Arabic site.</p>
    </div>
</div>
<div class="mt-6 flex gap-3">
    <button type="submit" class="adm-btn adm-btn-primary">Save</button>
    <a href="{{ route('admin.brands.index') }}" class="adm-btn text-gray-600 hover:text-ink">Cancel</a>
</div>
