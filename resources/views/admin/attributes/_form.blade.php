@csrf
<div class="grid md:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium" for="name">Name (English)</label>
        <input id="name" name="name" type="text" value="{{ old('name', $attribute->name) }}" required class="mt-1 w-full border-gray-300 rounded" placeholder="Size">
    </div>
    <div>
        <label class="block text-sm font-medium" for="name_ar">Name (Arabic)</label>
        <input id="name_ar" name="name_ar" type="text" dir="rtl" value="{{ old('name_ar', $attribute->name_ar) }}" class="mt-1 w-full border-gray-300 rounded">
    </div>
    <div>
        <label class="block text-sm font-medium" for="sort_order">Sort order</label>
        <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $attribute->sort_order ?? 0) }}" class="mt-1 w-full border-gray-300 rounded">
    </div>
</div>
<div class="mt-4">
    <label class="block text-sm font-medium" for="values">Values</label>
    <p class="text-xs text-gray-500">One per line. Add the Arabic after a bar, for example: <code>Black | أسود</code></p>
    <textarea id="values" name="values" rows="8" class="mt-1 w-full border-gray-300 rounded font-mono text-sm">{{ old('values', $valuesText) }}</textarea>
    <p class="text-xs text-gray-500 mt-1">A value used by a product variation is never removed.</p>
</div>
<div class="mt-6 flex gap-3">
    <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded">Save</button>
    <a href="{{ route('admin.attributes.index') }}" class="px-4 py-2 text-gray-600">Cancel</a>
</div>
