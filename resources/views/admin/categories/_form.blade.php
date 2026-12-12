@csrf
<div class="grid md:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium" for="name">Name (English)</label>
        <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" required class="mt-1 w-full border-gray-300 rounded">
    </div>
    <div>
        <label class="block text-sm font-medium" for="name_ar">Name (Arabic)</label>
        <input id="name_ar" name="name_ar" type="text" dir="rtl" value="{{ old('name_ar', $category->name_ar) }}" class="mt-1 w-full border-gray-300 rounded">
    </div>
    <div>
        <label class="block text-sm font-medium" for="description">Description (English)</label>
        <textarea id="description" name="description" rows="3" class="mt-1 w-full border-gray-300 rounded">{{ old('description', $category->description) }}</textarea>
    </div>
    <div>
        <label class="block text-sm font-medium" for="description_ar">Description (Arabic)</label>
        <textarea id="description_ar" name="description_ar" rows="3" dir="rtl" class="mt-1 w-full border-gray-300 rounded">{{ old('description_ar', $category->description_ar) }}</textarea>
    </div>
    <div>
        <label class="block text-sm font-medium" for="slug">URL slug <span class="text-gray-400">(optional, made from the name)</span></label>
        <input id="slug" name="slug" type="text" value="{{ old('slug', $category->slug) }}" class="mt-1 w-full border-gray-300 rounded">
    </div>
    <div>
        <label class="block text-sm font-medium" for="sort_order">Sort order</label>
        <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="mt-1 w-full border-gray-300 rounded">
    </div>
</div>
<label class="mt-4 inline-flex items-center gap-2">
    <input type="hidden" name="status" value="0">
    <input type="checkbox" name="status" value="1" @checked(old('status', $category->status)) class="rounded border-gray-300">
    <span class="text-sm">Active (shown in the store)</span>
</label>
<div class="mt-6 flex gap-3">
    <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded">Save</button>
    <a href="{{ route('admin.categories.index') }}" class="px-4 py-2 text-gray-600">Cancel</a>
</div>
