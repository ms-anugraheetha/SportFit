<x-admin-layout :title="'Edit: '.$product->name">
    <x-slot name="actions">
        <a href="{{ route('admin.products.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All products</a>
        <a href="{{ route('admin.products.show', $product) }}" class="adm-btn adm-btn-secondary"><x-icon name="eye" class="w-4 h-4" /> Overview</a>
    </x-slot>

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
    @php
        $maxKb = (int) config('sportfit.images.max_kb');
        $remaining = max(0, $maxImages - $product->images->count());
    @endphp
    <section id="images" class="adm-card p-5 md:p-6 mb-6">
        <h2 class="text-lg font-semibold">Images <span class="text-sm font-normal text-gray-500">({{ $product->images->count() }} of {{ $maxImages }})</span></h2>
        <p class="text-sm text-gray-500 mb-4">JPG, PNG or WebP, up to {{ $maxKb / 1024 }} MB and 6000 × 6000 pixels each. The main image is shown first in the store. Drag images to reorder them, or use the arrows.</p>

        @if ($product->images->isNotEmpty())
            <ul class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 mb-6"
                x-data="imageSorter(@js(route('admin.products.images.order', $product)))" aria-label="Product images in display order">
                @foreach ($product->images as $image)
                    <li data-id="{{ $image->id }}" draggable="true"
                        @dragstart="start($event)" @dragover.prevent="over($event)" @drop.prevent="drop()" @dragend="end()"
                        class="rounded-lg border border-ink/10 bg-white p-2 {{ $image->is_primary ? 'ring-2 ring-ink' : '' }}" :class="dragging === {{ $image->id }} && 'opacity-40'">
                        <div class="relative">
                            <img src="{{ $image->url }}" alt="{{ $image->alt_text }}" class="w-full aspect-square object-cover rounded" loading="lazy">
                            <span class="absolute top-1 start-1 inline-flex items-center justify-center w-7 h-7 rounded bg-white/90 text-gray-600 cursor-grab" title="Drag to reorder" aria-hidden="true"><x-icon name="grip" class="w-4 h-4" /></span>
                            @if ($image->is_primary)<span class="absolute bottom-1 start-1 adm-badge adm-badge-ink">Main image</span>@endif
                        </div>

                        <div class="mt-2 flex items-center justify-center gap-1">
                            <form method="POST" action="{{ route('admin.products.images.move', [$product, $image]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" @disabled($loop->first) class="touch-target rounded-md hover:bg-sand disabled:opacity-30" title="Move earlier" aria-label="Move image {{ $loop->iteration }} earlier"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180 rtl:rotate-0" /></button>
                            </form>
                            <form method="POST" action="{{ route('admin.products.images.move', [$product, $image]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" @disabled($loop->last) class="touch-target rounded-md hover:bg-sand disabled:opacity-30" title="Move later" aria-label="Move image {{ $loop->iteration }} later"><x-icon name="arrow" class="w-3.5 h-3.5 rtl:rotate-180" /></button>
                            </form>
                            <x-admin.row-actions label="More for image {{ $loop->iteration }}">
                                @unless ($image->is_primary)
                                    <form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="adm-menu-item" role="menuitem">Make main image</button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('admin.products.images.replace', [$product, $image]) }}" enctype="multipart/form-data" x-data>
                                    @csrf
                                    <label class="adm-menu-item cursor-pointer" role="menuitem">
                                        Replace picture…
                                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only"
                                               @change="const f = $event.target.files[0]; if (! f) return;
                                                        if (! ['image/jpeg','image/png','image/webp'].includes(f.type)) { alert('Choose a JPG, PNG or WebP picture.'); $event.target.value = ''; return }
                                                        if (f.size > {{ $maxKb * 1024 }}) { alert('That picture is larger than {{ $maxKb / 1024 }} MB.'); $event.target.value = ''; return }
                                                        $el.form.submit()">
                                    </label>
                                </form>
                                <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" onsubmit="return confirm('Delete this image?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="adm-menu-item text-brand-dark" role="menuitem">Delete</button>
                                </form>
                            </x-admin.row-actions>
                        </div>

                        <form method="POST" action="{{ route('admin.products.images.update', [$product, $image]) }}" class="mt-1 flex gap-1">
                            @csrf @method('PATCH')
                            <label for="alt-{{ $image->id }}" class="sr-only">Description of image {{ $loop->iteration }}</label>
                            <input id="alt-{{ $image->id }}" name="alt_text" type="text" maxlength="255" value="{{ $image->alt_text }}" placeholder="Describe the picture" class="adm-input text-xs w-full min-w-0">
                            <button type="submit" class="adm-btn adm-btn-secondary adm-btn-sm shrink-0">Save</button>
                        </form>
                    </li>
                @endforeach
                <li class="col-span-full text-sm" x-show="message" x-cloak x-text="message" :class="error ? 'text-brand-dark' : 'font-semibold text-ink'" role="status"></li>
            </ul>
        @else
            <p class="text-gray-500 text-sm mb-4">No images yet.</p>
        @endif

        @if ($remaining > 0)
            <form method="POST" action="{{ route('admin.products.images.store', $product) }}" enctype="multipart/form-data"
                  x-data="imageUpload({{ $remaining }}, {{ $maxKb }})" @submit="if (! canSubmit) $event.preventDefault()">
                @csrf
                <label class="flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-ink/20 p-6 text-center cursor-pointer hover:border-ink/40"
                       :class="dragover && 'border-ink bg-sand/40'" @dragover.prevent="dragover = true" @dragleave="dragover = false" @drop.prevent="dropped($event)">
                    <x-icon name="upload" class="w-6 h-6 text-gray-500" />
                    <span class="text-sm font-medium">Choose pictures or drop them here</span>
                    <span class="text-xs text-gray-500">Up to {{ $remaining }} more</span>
                    <input x-ref="input" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" @change="picked($event.target.files)">
                </label>

                <ul class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-3" x-show="files.length" x-cloak aria-label="Pictures ready to upload">
                    <template x-for="(file, i) in files" :key="file.key">
                        <li class="rounded-lg border p-2 text-xs" :class="file.error ? 'border-brand/40 bg-brand/5' : 'border-ink/10'">
                            <img :src="file.url" alt="" class="w-full aspect-square object-cover rounded" x-show="file.url">
                            <div class="mt-1 truncate font-medium" x-text="file.name"></div>
                            <div class="text-gray-500" x-text="file.size"></div>
                            <div class="text-brand-dark" x-show="file.error" x-text="file.error" role="alert"></div>
                            <button type="button" class="adm-link mt-1" @click="remove(i)">Remove</button>
                        </li>
                    </template>
                </ul>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button type="submit" class="adm-btn adm-btn-primary" :disabled="! canSubmit">Upload <span x-show="validCount" x-text="validCount"></span></button>
                    <span class="text-sm text-brand-dark" x-show="files.length && ! canSubmit" x-cloak>Remove the pictures marked in red first.</span>
                </div>
            </form>
        @else
            <p class="adm-alert bg-amber-50 border-amber-500 text-amber-900">The image limit has been reached. Delete an image to add another, or replace one from its menu.</p>
        @endif
    </section>
</x-admin-layout>
