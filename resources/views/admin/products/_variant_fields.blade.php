@php
    // $base: '' for a saved product's own forms, or "variants[N]" for a row on the New product form. $row: that row's old input.
    $base = $base ?? '';
    $row = $row ?? null;
    $nm = fn (string $field, ?string $sub = null) => ($base === '' ? $field : $base.'['.$field.']').($sub !== null ? '['.$sub.']' : '');
    $selected = $row !== null
        ? array_map('intval', array_filter((array) ($row['values'] ?? [])))
        : ($variant->exists ? $variant->attributeValues->pluck('id')->all() : []);
    $sku = $row !== null ? ($row['sku'] ?? '') : $variant->sku;
    $price = $row !== null ? ($row['price'] ?? '') : ($variant->exists ? \App\Support\Money::toInput($variant->price_minor) : '');
    $stock = $row !== null ? ($row['stock_quantity'] ?? 0) : $variant->stock_quantity;
    $low = $row !== null ? ($row['low_stock_threshold'] ?? 5) : $variant->low_stock_threshold;
    $active = $row !== null ? filter_var($row['is_active'] ?? '1', FILTER_VALIDATE_BOOLEAN) : $variant->is_active;
@endphp
<div class="grid md:grid-cols-6 gap-3 text-sm">
    @foreach ($attributes as $attribute)
        <div>
            <label class="adm-label" for="{{ $prefix }}-attr-{{ $attribute->id }}">{{ $attribute->name }}</label>
            <select id="{{ $prefix }}-attr-{{ $attribute->id }}" name="{{ $nm('values', (string) $attribute->id) }}" class="mt-1 w-full adm-input text-sm">
                <option value="">—</option>
                @foreach ($attribute->values as $value)
                    <option value="{{ $value->id }}" @selected(in_array($value->id, $selected))>{{ $value->value }}</option>
                @endforeach
            </select>
        </div>
    @endforeach
    <div>
        <label class="adm-label" for="{{ $prefix }}-sku">SKU</label>
        <input id="{{ $prefix }}-sku" name="{{ $nm('sku') }}" type="text" value="{{ $sku }}" class="mt-1 w-full adm-input text-sm">
    </div>
    <div>
        <label class="adm-label" for="{{ $prefix }}-price">Price (KWD)</label>
        <input id="{{ $prefix }}-price" name="{{ $nm('price') }}" type="text" inputmode="decimal" @if ($base === '') required @endif value="{{ $price }}" placeholder="0.000" class="mt-1 w-full adm-input text-sm">
    </div>
    <div>
        <label class="adm-label" for="{{ $prefix }}-stock">Stock</label>
        @if ($variant->exists ?? false)<input type="hidden" name="{{ $nm('stock_seen') }}" value="{{ $variant->stock_quantity }}">@endif
        <input id="{{ $prefix }}-stock" name="{{ $nm('stock_quantity') }}" type="number" min="0" @if ($base === '') required @endif value="{{ $stock }}" class="mt-1 w-full adm-input text-sm">
    </div>
    <div>
        <label class="adm-label" for="{{ $prefix }}-low">Low-stock alert at</label>
        <input id="{{ $prefix }}-low" name="{{ $nm('low_stock_threshold') }}" type="number" min="0" value="{{ $low }}" class="mt-1 w-full adm-input text-sm">
    </div>
    <div class="flex items-end">
        <label class="inline-flex items-center gap-2">
            <input type="hidden" name="{{ $nm('is_active') }}" value="0">
            <input type="checkbox" name="{{ $nm('is_active') }}" value="1" @checked($active) class="adm-check">
            Active
        </label>
    </div>
</div>
