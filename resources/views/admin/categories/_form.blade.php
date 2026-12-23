@csrf
@php $hasChildren = $category->exists && $category->children()->exists(); @endphp
<div class="mb-4 max-w-md">
    <label class="adm-label" for="parent_id">Parent category</label>
    @if ($hasChildren)
        <p class="mt-1 text-sm text-gray-500">Main category. It has subcategories, so it can't be placed under another category.</p>
    @else
        <select id="parent_id" name="parent_id" class="mt-1 w-full adm-input">
            <option value="">None (main category)</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Choose a main category to make this a subcategory (for example Cardio for Treadmills). Two levels only.</p>
    @endif
    @error('parent_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
<div class="grid md:grid-cols-2 gap-4">
    <div>
        <label class="adm-label" for="name">Name (English)</label>
        <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" required class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="name_ar">Name (Arabic)</label>
        <input id="name_ar" name="name_ar" type="text" dir="rtl" value="{{ old('name_ar', $category->name_ar) }}" class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="description">Description (English)</label>
        <textarea id="description" name="description" rows="3" class="mt-1 w-full adm-input">{{ old('description', $category->description) }}</textarea>
    </div>
    <div>
        <label class="adm-label" for="description_ar">Description (Arabic)</label>
        <textarea id="description_ar" name="description_ar" rows="3" dir="rtl" class="mt-1 w-full adm-input">{{ old('description_ar', $category->description_ar) }}</textarea>
    </div>
    <div>
        <label class="adm-label" for="slug">URL slug <span class="text-gray-400">(optional, made from the name)</span></label>
        <input id="slug" name="slug" type="text" value="{{ old('slug', $category->slug) }}" class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="sort_order">Sort order</label>
        <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="mt-1 w-full adm-input">
    </div>
</div>
<div class="mt-4">
    <label class="adm-label" for="image">Image <span class="text-gray-400">(main categories: the homepage cards; subcategories: the round photo on their category page. JPG, PNG or WebP, up to 2 MB). Until you upload one, a temporary picture is shown.</span></label>
    @if ($category->image_url)
        <img src="{{ $category->image_url }}" alt="" class="mt-2 h-24 rounded border">
        <label class="mt-2 inline-flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1" class="adm-check"> Remove the current image</label>
    @endif
    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block text-sm">
    @error('image')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
<label class="mt-4 inline-flex items-center gap-2">
    <input type="hidden" name="status" value="0">
    <input type="checkbox" name="status" value="1" @checked(old('status', $category->status)) class="adm-check">
    <span class="text-sm">Active (shown in the store; hiding a main category also hides its subcategories)</span>
</label>
<div class="mt-6 flex gap-3">
    <button type="submit" class="adm-btn adm-btn-primary">Save</button>
    <a href="{{ route('admin.categories.index') }}" class="adm-btn text-gray-600 hover:text-ink">Cancel</a>
</div>
