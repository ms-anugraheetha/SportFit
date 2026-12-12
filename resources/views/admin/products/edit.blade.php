<x-admin-layout :title="'Edit: '.$product->name">

    {{-- Details --}}
    <form method="POST" action="{{ route('admin.products.update', $product) }}" class="bg-white rounded shadow-sm p-6 mb-6">
        @method('PUT')
        @include('admin.products._form')
    </form>

    {{-- Variations --}}
    <section class="bg-white rounded shadow-sm p-6 mb-6">
        <h2 class="text-lg font-semibold">Variations</h2>
        <p class="text-sm text-gray-500 mb-4">Each variation has its own SKU, price (in KWD) and stock. Choose a value per attribute, or leave all blank for a single standard version.</p>

        @foreach ($product->variants as $variant)
            <form id="variant-{{ $variant->id }}" method="POST" action="{{ route('admin.products.variants.update', [$product, $variant]) }}" class="border rounded p-3 mb-3">
                @csrf @method('PUT')
                @include('admin.products._variant_fields', ['variant' => $variant, 'prefix' => 'v'.$variant->id])
                <div class="mt-3 flex items-center gap-4">
                    <button type="submit" class="bg-gray-900 text-white px-3 py-1.5 rounded text-sm">Save variation</button>
                    <button type="submit" form="delete-variant-{{ $variant->id }}" class="text-red-600 text-sm">Delete</button>
                    <span class="text-sm text-gray-500">{{ $variant->label }}@if ($variant->reserved_quantity > 0) · {{ $variant->reserved_quantity }} reserved by open orders @endif</span>
                    @if ($variant->available_quantity === 0)
                        <span class="px-2 py-0.5 rounded text-xs bg-red-100 text-red-800">Out of stock</span>
                    @elseif ($variant->is_low_stock)
                        <span class="px-2 py-0.5 rounded text-xs bg-amber-100 text-amber-800">Low stock</span>
                    @endif
                </div>
            </form>
            <form id="delete-variant-{{ $variant->id }}" method="POST" action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}" onsubmit="return confirm('Delete this variation?')">
                @csrf @method('DELETE')
            </form>
        @endforeach

        <form method="POST" action="{{ route('admin.products.variants.store', $product) }}" class="border border-dashed rounded p-3">
            @csrf
            <h3 class="font-medium mb-2">Add a variation</h3>
            @include('admin.products._variant_fields', ['variant' => new \App\Models\ProductVariant(['is_active' => true, 'stock_quantity' => 0, 'low_stock_threshold' => 5]), 'prefix' => 'new'])
            <button type="submit" class="mt-3 bg-gray-900 text-white px-3 py-1.5 rounded text-sm">Add variation</button>
        </form>
    </section>

    {{-- Images --}}
    <section class="bg-white rounded shadow-sm p-6 mb-6">
        <h2 class="text-lg font-semibold">Images <span class="text-sm font-normal text-gray-500">({{ $product->images->count() }} of {{ $maxImages }})</span></h2>
        <p class="text-sm text-gray-500 mb-4">JPG, PNG or WebP, up to {{ config('sportfit.images.max_kb') / 1024 }} MB each. The main image is shown first in the store.</p>

        <div class="flex flex-wrap gap-4 mb-4">
            @forelse ($product->images as $image)
                <div class="w-40 border rounded p-2 text-center {{ $image->is_primary ? 'ring-2 ring-green-500' : '' }}">
                    <img src="{{ $image->url }}" alt="{{ $image->alt_text }}" class="w-full h-28 object-cover rounded">
                    <div class="mt-2 text-xs space-y-1">
                        @if ($image->is_primary)
                            <div class="text-green-700 font-medium">Main image</div>
                        @else
                            <form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="text-blue-600">Make main</button>
                            </form>
                        @endif
                        <div class="flex justify-center gap-3">
                            <form method="POST" action="{{ route('admin.products.images.move', [$product, $image]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" @disabled($loop->first) class="disabled:opacity-30" title="Move earlier">←</button>
                            </form>
                            <form method="POST" action="{{ route('admin.products.images.move', [$product, $image]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" @disabled($loop->last) class="disabled:opacity-30" title="Move later">→</button>
                            </form>
                            <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" onsubmit="return confirm('Delete this image?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-red-600">Delete</button>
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
                <button type="submit" class="bg-gray-900 text-white px-3 py-1.5 rounded text-sm">Upload</button>
            </form>
        @else
            <p class="text-sm text-amber-700">The image limit has been reached. Delete an image to add another.</p>
        @endif
    </section>
</x-admin-layout>
