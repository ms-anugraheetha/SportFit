<x-admin-layout :title="$product->name" subtitle="Product overview">
    <x-slot name="actions">
        <a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All products</a>
        @if (! $product->is_hidden)
            <a href="{{ route('products.show', ['locale' => 'en', 'slug' => $product->slug]) }}" target="_blank" rel="noopener" class="adm-btn adm-btn-secondary"><x-icon name="external" class="w-4 h-4" /> View in store</a>
        @endif
        <a href="{{ route('admin.products.edit', $product) }}" class="adm-btn adm-btn-primary">Edit</a>
    </x-slot>

    @php
        $variants = $product->variants;
        $available = $variants->where('is_active', true)->sum('available_quantity');
    @endphp

    <div class="grid gap-4 grid-cols-2 lg:grid-cols-4 mb-6">
        <x-admin.stat label="Status" :value="$product->is_hidden ? 'Hidden' : ($product->is_available ? 'Live' : 'Unavailable')" />
        <x-admin.stat label="Variations" :value="$variants->count()" />
        <x-admin.stat label="Available to sell" :value="$available" />
        <x-admin.stat label="Images" :value="$product->images->count()" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="adm-card p-5 md:p-6 lg:col-span-2">
            <h2 class="text-lg font-semibold mb-4">Details</h2>
            <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                <div><dt class="text-gray-500">Name</dt><dd class="font-medium">{{ $product->name }}</dd></div>
                <div><dt class="text-gray-500">Arabic name</dt><dd class="font-medium" dir="rtl" lang="ar">{{ $product->name_ar ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Category</dt><dd>{{ $product->category?->full_name ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Brand</dt><dd>{{ $product->brand?->name ?? '—' }}</dd></div>
                <div><dt class="text-gray-500">Web address (slug)</dt><dd class="break-all">{{ $product->slug }}</dd></div>
                <div><dt class="text-gray-500">Dispatch time</dt><dd>{{ $product->dispatch_time ?: '—' }}</dd></div>
                <div>
                    <dt class="text-gray-500">Labels</dt>
                    <dd class="flex flex-wrap gap-1 mt-0.5">
                        @foreach (['featured' => 'Featured', 'best_seller' => 'Best seller', 'new_arrival' => 'New arrival'] as $flag => $label)
                            @if ($product->{$flag})<span class="adm-badge adm-badge-ink">{{ $label }}</span>@endif
                        @endforeach
                        @if (! $product->featured && ! $product->best_seller && ! $product->new_arrival)—@endif
                    </dd>
                </div>
                <div class="sm:col-span-2"><dt class="text-gray-500">Short description</dt><dd class="whitespace-pre-line">{{ $product->short_description ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-500">Short description (Arabic)</dt><dd class="whitespace-pre-line" dir="rtl" lang="ar">{{ $product->short_description_ar ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-500">Description</dt><dd class="whitespace-pre-line">{{ $product->description ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-500">Description (Arabic)</dt><dd class="whitespace-pre-line" dir="rtl" lang="ar">{{ $product->description_ar ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">SEO title</dt><dd>{{ $product->meta_title ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">SEO description</dt><dd>{{ $product->meta_description ?: '—' }}</dd></div>
            </dl>

            @if ($product->specs->isNotEmpty())
                <h3 class="font-semibold mt-6 mb-2">Product details</h3>
                <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                    @foreach ($product->specs as $spec)
                        <div class="flex justify-between gap-3 border-b border-ink/5 py-1"><dt class="text-gray-500">{{ $spec->name }}</dt><dd>{{ $spec->value }}</dd></div>
                    @endforeach
                </dl>
            @endif
        </section>

        <section class="adm-card p-5 md:p-6">
            <h2 class="text-lg font-semibold mb-4">Images</h2>
            @if ($product->images->isEmpty())
                <p class="text-sm text-gray-500">No images yet. <a href="{{ route('admin.products.edit', $product) }}#images" class="adm-link">Add images</a></p>
            @else
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($product->images as $image)
                        <figure class="relative">
                            <img src="{{ $image->url }}" alt="{{ $image->alt_text }}" class="w-full aspect-square object-cover rounded {{ $image->is_primary ? 'ring-2 ring-ink' : '' }}" loading="lazy">
                            @if ($image->is_primary)<figcaption class="absolute bottom-1 start-1 adm-badge adm-badge-ink">Main</figcaption>@endif
                        </figure>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section class="adm-card mt-6 overflow-x-auto">
        <h2 class="text-lg font-semibold p-5 md:p-6 pb-0 md:pb-0">Variations</h2>
        <table class="adm-table table-stack mt-4">
            <thead><tr><th>SKU</th><th>Variation</th><th>Price</th><th>On hand</th><th>Reserved</th><th>Available</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($variants as $variant)
                    <tr>
                        <td data-label="SKU" class="font-mono text-xs">{{ $variant->sku ?: '—' }}</td>
                        <td data-label="Variation">{{ $variant->label }}</td>
                        <td data-label="Price" class="whitespace-nowrap">{{ \App\Support\Money::format($variant->price_minor) }}</td>
                        <td data-label="On hand">{{ $variant->stock_quantity }}</td>
                        <td data-label="Reserved">{{ $variant->reserved_quantity }}</td>
                        <td data-label="Available">{{ $variant->available_quantity }}</td>
                        <td data-label="Status">
                            @if (! $variant->is_active)
                                <span class="adm-badge adm-badge-muted">Inactive</span>
                            @elseif ($variant->available_quantity === 0)
                                <span class="adm-badge adm-badge-bad">Out of stock</span>
                            @elseif ($variant->is_low_stock)
                                <span class="adm-badge adm-badge-warn">Low stock</span>
                            @else
                                <span class="adm-badge adm-badge-ok">In stock</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-gray-500">No variations yet, so customers cannot buy this product. <a href="{{ route('admin.products.edit', $product) }}" class="adm-link">Add one</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</x-admin-layout>
