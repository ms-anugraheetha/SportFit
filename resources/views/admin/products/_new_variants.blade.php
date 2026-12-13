{{-- Variations on the New product form. Each row is one buyable version: attribute values, SKU, price (KWD) and stock. A row left blank is ignored. --}}
@php
    $blank = ['is_active' => '1', 'stock_quantity' => 0, 'low_stock_threshold' => 5];
    $rows = old('variants');
    $rows = is_array($rows) && $rows ? array_values($rows) : [$blank];
    $empty = new \App\Models\ProductVariant();
@endphp
<fieldset class="mt-8 border-t border-ink/10 pt-6"
          x-data="{ next: {{ count($rows) }}, add() { this.$refs.rows.insertAdjacentHTML('beforeend', this.$refs.tpl.innerHTML.replaceAll('__INDEX__', this.next++)); } }">
    <legend class="text-lg font-semibold">Variations</legend>
    <p class="text-sm text-gray-500 mt-1 mb-4">
        The versions customers can buy, each with its own SKU, price (in KWD) and stock. Pick a value per attribute, for example 10 kg and Black, or leave the attributes blank for a single standard version.
        Without a variation the product has no price and cannot be bought.
        @if ($attributes->isEmpty())
            There are no attributes yet: <a class="adm-link" href="{{ route('admin.attributes.index') }}">create attributes</a> such as Weight or Colour first if you need them.
        @endif
    </p>
    @error('variants')<p class="adm-alert mb-3" role="alert">{{ $message }}</p>@enderror

    <div x-ref="rows" class="space-y-3">
        @foreach ($rows as $i => $row)
            <div data-variant-row class="rounded-lg border border-ink/10 bg-sand/30 p-3 md:p-4">
                @include('admin.products._variant_fields', ['variant' => $empty, 'prefix' => 'nv'.$i, 'base' => 'variants['.$i.']', 'row' => $row])
                <button type="button" class="adm-btn adm-btn-danger adm-btn-sm mt-3" onclick="this.closest('[data-variant-row]').remove()">Remove</button>
            </div>
        @endforeach
    </div>

    {{-- Blueprint for "Add another variation": inert until copied, so its fields are never submitted. __INDEX__ becomes the next row number. --}}
    <template x-ref="tpl">
        <div data-variant-row class="rounded-lg border border-ink/10 bg-sand/30 p-3 md:p-4">
            @include('admin.products._variant_fields', ['variant' => $empty, 'prefix' => 'nv__INDEX__', 'base' => 'variants[__INDEX__]', 'row' => $blank])
            <button type="button" class="adm-btn adm-btn-danger adm-btn-sm mt-3" onclick="this.closest('[data-variant-row]').remove()">Remove</button>
        </div>
    </template>
    <button type="button" class="adm-btn adm-btn-secondary mt-3" @click="add()">Add another variation</button>
</fieldset>
