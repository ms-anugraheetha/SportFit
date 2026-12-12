@php
    $selected = $variant->exists ? $variant->attributeValues->pluck('id')->all() : [];
@endphp
<div class="grid md:grid-cols-6 gap-3 text-sm">
    @foreach ($attributes as $attribute)
        <div>
            <label class="block font-medium" for="{{ $prefix }}-attr-{{ $attribute->id }}">{{ $attribute->name }}</label>
            <select id="{{ $prefix }}-attr-{{ $attribute->id }}" name="values[{{ $attribute->id }}]" class="mt-1 w-full border-gray-300 rounded text-sm">
                <option value="">—</option>
                @foreach ($attribute->values as $value)
                    <option value="{{ $value->id }}" @selected(in_array($value->id, $selected))>{{ $value->value }}</option>
                @endforeach
            </select>
        </div>
    @endforeach
    <div>
        <label class="block font-medium" for="{{ $prefix }}-sku">SKU</label>
        <input id="{{ $prefix }}-sku" name="sku" type="text" value="{{ $variant->sku }}" class="mt-1 w-full border-gray-300 rounded text-sm">
    </div>
    <div>
        <label class="block font-medium" for="{{ $prefix }}-price">Price (KWD)</label>
        <input id="{{ $prefix }}-price" name="price" type="text" inputmode="decimal" required value="{{ $variant->exists ? \App\Support\Money::toInput($variant->price_minor) : '' }}" placeholder="0.000" class="mt-1 w-full border-gray-300 rounded text-sm">
    </div>
    <div>
        <label class="block font-medium" for="{{ $prefix }}-stock">Stock</label>
        <input id="{{ $prefix }}-stock" name="stock_quantity" type="number" min="0" required value="{{ $variant->stock_quantity }}" class="mt-1 w-full border-gray-300 rounded text-sm">
    </div>
    <div>
        <label class="block font-medium" for="{{ $prefix }}-low">Low-stock alert at</label>
        <input id="{{ $prefix }}-low" name="low_stock_threshold" type="number" min="0" value="{{ $variant->low_stock_threshold }}" class="mt-1 w-full border-gray-300 rounded text-sm">
    </div>
    <div class="flex items-end">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked($variant->is_active) class="rounded border-gray-300">
            Active
        </label>
    </div>
</div>
