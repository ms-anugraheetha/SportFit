@csrf
<div class="grid md:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium" for="title">Title (English)</label>
        <input id="title" name="title" type="text" value="{{ old('title', $banner->title) }}" class="mt-1 w-full border-gray-300 rounded">
    </div>
    <div>
        <label class="block text-sm font-medium" for="title_ar">Title (Arabic)</label>
        <input id="title_ar" name="title_ar" type="text" dir="rtl" value="{{ old('title_ar', $banner->title_ar) }}" class="mt-1 w-full border-gray-300 rounded">
    </div>
    <div>
        <label class="block text-sm font-medium" for="subtitle">Subtitle (English)</label>
        <textarea id="subtitle" name="subtitle" rows="2" class="mt-1 w-full border-gray-300 rounded">{{ old('subtitle', $banner->subtitle) }}</textarea>
    </div>
    <div>
        <label class="block text-sm font-medium" for="subtitle_ar">Subtitle (Arabic)</label>
        <textarea id="subtitle_ar" name="subtitle_ar" rows="2" dir="rtl" class="mt-1 w-full border-gray-300 rounded">{{ old('subtitle_ar', $banner->subtitle_ar) }}</textarea>
    </div>
    <div>
        <label class="block text-sm font-medium" for="button_text">Button text (English)</label>
        <input id="button_text" name="button_text" type="text" value="{{ old('button_text', $banner->button_text) }}" class="mt-1 w-full border-gray-300 rounded">
    </div>
    <div>
        <label class="block text-sm font-medium" for="button_text_ar">Button text (Arabic)</label>
        <input id="button_text_ar" name="button_text_ar" type="text" dir="rtl" value="{{ old('button_text_ar', $banner->button_text_ar) }}" class="mt-1 w-full border-gray-300 rounded">
    </div>
    <div>
        <label class="block text-sm font-medium" for="button_url">Button link</label>
        <input id="button_url" name="button_url" type="text" placeholder="/products" value="{{ old('button_url', $banner->button_url) }}" class="mt-1 w-full border-gray-300 rounded">
        <p class="text-xs text-gray-500 mt-1">A path like <code>/products</code> (the language is added automatically) or a full https:// link.</p>
    </div>
    <div>
        <label class="block text-sm font-medium" for="sort_order">Sort order</label>
        <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $banner->sort_order ?? 0) }}" class="mt-1 w-full border-gray-300 rounded">
        <p class="text-xs text-gray-500 mt-1">The active banner with the lowest number is shown.</p>
    </div>
    <div>
        <label class="block text-sm font-medium" for="desktop_image">Desktop image</label>
        @if ($banner->desktop_url)<img src="{{ $banner->desktop_url }}" alt="" class="h-20 rounded mb-2">@endif
        <input id="desktop_image" name="desktop_image" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm">
    </div>
    <div>
        <label class="block text-sm font-medium" for="mobile_image">Mobile image (optional)</label>
        @if ($banner->mobile_url)<img src="{{ $banner->mobile_url }}" alt="" class="h-20 rounded mb-2">@endif
        <input id="mobile_image" name="mobile_image" type="file" accept="image/jpeg,image/png,image/webp" class="text-sm">
    </div>
</div>
<label class="mt-4 inline-flex items-center gap-2">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active)) class="rounded border-gray-300">
    <span class="text-sm">Active</span>
</label>
<div class="mt-6 flex gap-3">
    <button type="submit" class="bg-gray-900 text-white px-4 py-2 rounded">Save</button>
    <a href="{{ route('admin.banners.index') }}" class="px-4 py-2 text-gray-600">Cancel</a>
</div>
