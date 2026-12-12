<x-admin-layout :title="'Edit: '.$product->
    <x-slot name="actions"><a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All products</a></x-slot>name">

    {{-- Details --}}
    <form method="POST" action="{{ route('admin.products.update', $product) }}" class="adm-card p-5 md:p-6 mb-6">
        @method('PUT')
        @include('admin.products._form')
    </form>

    {{-- Variations --}}
    <section class="adm-card p-5 md:p-6 mb-6">
        <h2 class="text-lg font-semibold">Variations</h2>
        <p class="text-sm text-gray-500 mb-4">Each variation has its own SKU, price (in KWD) and stock. Choose a value per attribute, or leave all blank for a single standard version.</p>

        @foreach ($product->variants as $variant)
            <form id="variant-{{ $variant->id }}" method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" class="rounded-lg border border-ink/10 bg-sand/30 p-3 md:p-4 mb-3">
                @csrf @method('PUT')
                @include('admin.products._variant_fields', ['variant' => $variant, 'prefix' => 'v'.$variant->id])
                <div class="mt-3 flex flex-wrap items-center gap-2 md:gap-3">
                    <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Save variation</button>
                    <button type="submit" form="delete-variant-{{ $variant->id }}" class="adm-btn adm-btn-danger adm-btn-sm">Delete</button>
                    <span class="text-sm text-gray-500">{{ $variant->label }}@if ($variant->reserved_quantity > 0) · {{ $variant->reserved_quantity }} reserved by open orders @endif</span>
                    @if ($variant->available_quantity === 0)
                        <span class="adm-badge adm-badge-bad">Out of stock</span>
                    @elseif ($variant->is_low_stock)
                        <span class="adm-badge adm-badge-warn">Low stock</span>
                    @endif
                </div>
            </form>
            <form id="delete-variant-{{ $variant->id }}" method="POST" action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}" onsubmit="return confirm('Delete this variation?')">
                @csrf @method('DELETE')
            </form>
        @endforeach

        <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" class="rounded-lg border border-dashed border-ink/25 p-3 md:p-4">
            @csrf
            <h3 class="font-medium mb-2">Add a variation</h3>
            @include('admin.products._variant_fields', ['variant' => new \App\Models\ProductVariant(['is_active' => true, 'stock_quantity' => 0, 'low_stock_threshold' => 5]), 'prefix' => 'new'])
            <button type="submit" class="mt-3 adm-btn adm-btn-primary adm-btn-sm">Add variation</button>
        </form>
    </section>

    {{-- Images --}}
    <section class="adm-card p-5 md:p-6 mb-6">
        <h2 class="text-lg font-semibold">Images <span class="text-sm font-normal text-gray-500">({{ $product->images->count() }} of {{ $maxImages }})</span></h2>
        <p class="text-sm text-gray-500 mb-4">JPG, PNG or WebP, up to {{ config('sportfit.images.max_kb') / 1024 }} MB each. The main image is shown first in the store.</p>

        <div class="flex flex-wrap gap-4 mb-4">
            @forelse ($product->images as $image)
                <div class="w-[calc(50%-0.5rem)] sm:w-40 rounded-lg border border-ink/10 p-2 text-center {{ $image->is_primary ? 'ring-2 ring-ink' : '' }}">
                    <img src="{{ $image->url }}" alt="{{ $image->alt_text }}" class="w-full h-28 object-cover rounded">
                    <div class="mt-2 text-xs space-y-1">
                        @if ($image->is_primary)
                            <div class="adm-badge adm-badge-ok">Main image</div>
                        @else
                            <form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="adm-link">Make main</button>
                            </form>
                        @endif
                        <div class="flex items-center justify-center gap-1">
                            <form method="POST" action="{{ route('admin.products.images.move', [$product, $image]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" @disabled($loop->first) class="touch-target rounded-md hover:bg-sand disabled:opacity-30" title="Move earlier" aria-label="Move earlier"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /></button>
                            </form>
                            <form method="POST" action="{{ route('admin.products.images.move', [$product, $image]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" @disabled($loop->last) class="touch-target rounded-md hover:bg-sand disabled:opacity-30" title="Move later" aria-label="Move later"><x-icon name="arrow" class="w-3.5 h-3.5" /></button>
                            </form>
                            <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" onsubmit="return confirm('Delete this image?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-gray-500 text-sm">No images yet.</p>
            @endforelse
        </div>

        @if ($product->images->count() < $maxImages)
            <form method="POST" action="{{ route('admin.products.images.store', $product) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                @csrf
                <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" required class="text-sm">
                <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Upload</button>
            </form>
        @else
            <p class="adm-alert bg-amber-50 border-amber-500 text-amber-900">The image limit has been reached. Delete an image to add another.</p>
        @endif
    </section>
</x-admin-layout>
