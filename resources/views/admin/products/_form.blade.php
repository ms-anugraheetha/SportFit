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
        <label class="adm-label" for="category_id">Category <span class="text-gray-400">(a subcategory is best, e.g. Treadmills)</span></label>
        <select id="category_id" name="category_id" required class="mt-1 w-full adm-input">
            <option value="">Choose…</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                @foreach ($category->children as $child)
                    <option value="{{ $child->id }}" @selected(old('category_id', $product->category_id) == $child->id)>&nbsp;&nbsp;&nbsp;↳ {{ $child->name }}</option>
                @endforeach
            @endforeach
        </select>
    </div>
    <div>
        <label class="adm-label" for="brand_id">Brand <span class="text-gray-400">(optional, add new ones under Brands)</span></label>
        <select id="brand_id" name="brand_id" class="mt-1 w-full adm-input">
            <option value="">No brand</option>
            @foreach ($brands as $brand)
                <option value="{{ $brand->id }}" @selected(old('brand_id', $product->brand_id) == $brand->id)>{{ $brand->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="md:col-span-2">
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

<details class="mt-6 border-t border-ink/10 pt-4" @if ($errors->hasAny(['meta_title', 'meta_description']) || $product->meta_title || $product->meta_description) open @endif>
    <summary class="cursor-pointer text-sm font-semibold min-h-[2.75rem] md:min-h-0 flex items-center">Search engine (SEO) <span class="ms-1 font-normal text-gray-500">(optional)</span></summary>
    <div class="grid md:grid-cols-2 gap-4 mt-3">
        <div>
            <label class="adm-label" for="meta_title">SEO title</label>
            <input id="meta_title" name="meta_title" type="text" maxlength="255" value="{{ old('meta_title', $product->meta_title) }}" class="mt-1 w-full adm-input">
            <p class="adm-help">Page title for search engines on the English site. Blank: the product name is used.</p>
        </div>
        <div>
            <label class="adm-label" for="meta_description">SEO description</label>
            <textarea id="meta_description" name="meta_description" rows="2" maxlength="500" class="mt-1 w-full adm-input">{{ old('meta_description', $product->meta_description) }}</textarea>
        </div>
    </div>
</details>

{{-- Optional details: Colour, Weight, Material... any name and value. They are shown on the product page and do not affect price or stock (use Variations for that). --}}
@php
    $specRows = old('specs', $product->exists ? $product->specs->map(fn ($s) => $s->only(['name', 'name_ar', 'value', 'value_ar']))->all() : []);
@endphp
<fieldset class="mt-8 border-t border-ink/10 pt-6" x-data="{ rows: @js(array_values($specRows)), add() { if (this.rows.length < 30) this.rows.push({ name: '', name_ar: '', value: '', value_ar: '' }) } }">
    <legend class="text-lg font-semibold">Details <span class="text-sm font-normal text-gray-500">(optional)</span></legend>
    <p class="text-sm text-gray-500 mt-1 mb-4">Extra facts such as Colour, Weight or Material. Add as many as you need, with any name. Shown on the product page. For options the customer picks (with their own price or stock) use Variations.</p>
    <datalist id="spec-names">@foreach ($specNames as $n)<option value="{{ $n }}">@endforeach</datalist>
    @error('specs')<p class="adm-alert mb-3" role="alert">{{ $message }}</p>@enderror

    <div class="space-y-3">
        <template x-for="(row, i) in rows" :key="i">
            <div class="rounded-lg border border-ink/10 bg-sand/30 p-3">
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="adm-label" :for="'spec-name-' + i">Name</label>
                        <input :id="'spec-name-' + i" :name="'specs[' + i + '][name]'" x-model="row.name" list="spec-names" maxlength="100" class="mt-1 w-full adm-input" placeholder="e.g. Weight">
                    </div>
                    <div>
                        <label class="adm-label" :for="'spec-value-' + i">Value</label>
                        <input :id="'spec-value-' + i" :name="'specs[' + i + '][value]'" x-model="row.value" maxlength="255" class="mt-1 w-full adm-input" placeholder="e.g. 20 kg">
                    </div>
                    <div>
                        <label class="adm-label" :for="'spec-name-ar-' + i">Name (Arabic)</label>
                        <input :id="'spec-name-ar-' + i" :name="'specs[' + i + '][name_ar]'" x-model="row.name_ar" dir="rtl" maxlength="100" class="mt-1 w-full adm-input">
                    </div>
                    <div>
                        <label class="adm-label" :for="'spec-value-ar-' + i">Value (Arabic)</label>
                        <input :id="'spec-value-ar-' + i" :name="'specs[' + i + '][value_ar]'" x-model="row.value_ar" dir="rtl" maxlength="255" class="mt-1 w-full adm-input">
                    </div>
                </div>
                <button type="button" class="adm-btn adm-btn-danger adm-btn-sm mt-3" @click="rows.splice(i, 1)">Remove</button>
            </div>
        </template>
    </div>
    <button type="button" class="adm-btn adm-btn-secondary mt-3" @click="add()" :disabled="rows.length >= 30">Add detail</button>
</fieldset>

@unless ($product->exists)
    @include('admin.products._new_variants')
@endunless

<div class="mt-6 flex gap-3">
    <button type="submit" class="adm-btn adm-btn-primary">Save product</button>
    <a href="{{ route('admin.products.index') }}" class="adm-btn text-gray-600 hover:text-ink">Back to products</a>
</div>
