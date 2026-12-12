@csrf
<div class="grid md:grid-cols-2 gap-4">
    <div>
        <label class="adm-label" for="name">Name (English)</label>
        <input id="name" name="name" type="text" value="{{ old('name', $product->name) }}" required class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="name_ar">Name (Arabic)</label>
        <input id="name_ar" name="name_ar" type="text" dir="rtl" value="{{ old('name_ar', $product->name_ar) }}" class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="category_id">Category</label>
        <select id="category_id" name="category_id" required class="mt-1 w-full adm-input">
            <option value="">Choose…</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="adm-label" for="slug">URL slug <span class="text-gray-400">(optional, made from the name)</span></label>
        <input id="slug" name="slug" type="text" value="{{ old('slug', $product->slug) }}" class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="short_description">Short description (English)</label>
        <textarea id="short_description" name="short_description" rows="2" class="mt-1 w-full adm-input">{{ old('short_description', $product->short_description) }}</textarea>
    </div>
    <div>
        <label class="adm-label" for="short_description_ar">Short description (Arabic)</label>
        <textarea id="short_description_ar" name="short_description_ar" rows="2" dir="rtl" class="mt-1 w-full adm-input">{{ old('short_description_ar', $product->short_description_ar) }}</textarea>
    </div>
    <div>
        <label class="adm-label" for="description">Description (English)</label>
        <textarea id="description" name="description" rows="5" class="mt-1 w-full adm-input">{{ old('description', $product->description) }}</textarea>
    </div>
    <div>
        <label class="adm-label" for="description_ar">Description (Arabic)</label>
        <textarea id="description_ar" name="description_ar" rows="5" dir="rtl" class="mt-1 w-full adm-input">{{ old('description_ar', $product->description_ar) }}</textarea>
    </div>
    <div>
        <label class="adm-label" for="dispatch_time">Dispatch time <span class="text-gray-400">(for example "2–3 days")</span></label>
        <input id="dispatch_time" name="dispatch_time" type="text" value="{{ old('dispatch_time', $product->dispatch_time) }}" class="mt-1 w-full adm-input">
    </div>
</div>

<div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm">
    @foreach ([
        'is_available' => 'Available for sale',
        'is_hidden' => 'Hidden from the store',
        'featured' => 'Featured',
        'best_seller' => 'Best seller',
        'new_arrival' => 'New arrival',
    ] as $flag => $label)
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="{{ $flag }}" value="0">
            <input type="checkbox" name="{{ $flag }}" value="1" @checked(old($flag, $product->{$flag})) class="adm-check">
            {{ $label }}
        </label>
    @endforeach
</div>

<div class="mt-6 flex gap-3">
    <button type="submit" class="adm-btn adm-btn-primary">Save product</button>
    <a href="{{ route('admin.products.index') }}" class="adm-btn text-gray-600 hover:text-ink">Back to products</a>
</div>
