<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductSpec;
use App\Models\Setting;
use App\Support\Slug;
use App\Support\VariantFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $search = trim((string) $request->input('q'));
        $stock = $request->input('stock');

        $products = Product::query()
            ->with(['category', 'variants', 'images'])
            ->when($search !== '', function ($query) use ($search, $like) {
                $query->where(function ($inner) use ($search, $like) {
                    $inner->where('name', $like, "%{$search}%")
                        ->orWhere('name_ar', $like, "%{$search}%")
                        ->orWhereHas('variants', fn ($variants) => $variants->where('sku', $like, "%{$search}%"));
                });
            })
            ->when($request->filled('category'), fn ($query) => $query->where('category_id', $request->integer('category')))
            ->when($stock === 'out', fn ($query) => $query->outOfStock())
            ->when($stock === 'low', fn ($query) => $query->lowStock())
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $categories = Category::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'product' => new Product(['is_available' => true]),
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'specNames' => $this->specNames(),
            'attributes' => $this->attributes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Slug::unique(Product::class, ($data['slug'] ?? null) ?: $data['name']);
        $variants = $this->variantRows($request);   // validated before anything is saved

        $product = DB::transaction(function () use ($data, $request, $variants) {
            $product = Product::create($data);
            $this->syncSpecs($product, $request);

            foreach ($variants as ['columns' => $columns, 'values' => $valueIds]) {
                $product->variants()->create($columns)->attributeValues()->sync($valueIds);
            }

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)
            ->with('success', $variants ? 'Product created. Add images below.' : 'Product created. Add variations and images below.');
    }

    public function edit(Product $product): View
    {
        $product->load(['variants.attributeValues', 'images', 'specs']);

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'specNames' => $this->specNames(),
            'attributes' => $this->attributes(),
            'maxImages' => (int) Setting::get('max_product_images', config('sportfit.images.max_per_product')),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);
        $data['slug'] = Slug::unique(Product::class, ($data['slug'] ?? null) ?: $data['name'], $product->id);

        DB::transaction(function () use ($product, $data, $request) {
            $product->update($data);
            $this->syncSpecs($product, $request);
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Product saved.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    private function attributes()
    {
        return ProductAttribute::with('values')->orderBy('sort_order')->orderBy('name')->get();
    }

    /**
     * Variation rows from the New product form: [['columns' => db columns, 'values' => attribute value ids], ...].
     * A row left completely blank is skipped; a half-filled one is a validation error. Nothing is saved here.
     */
    private function variantRows(Request $request): array
    {
        $raw = $request->input('variants', []);
        $rows = collect(is_array($raw) ? $raw : [])
            ->filter(fn ($row) => is_array($row))
            ->reject(fn ($row) => trim((string) ($row['price'] ?? '')) === ''
                && trim((string) ($row['sku'] ?? '')) === ''
                && in_array(trim((string) ($row['stock_quantity'] ?? '')), ['', '0'], true)
                && array_filter((array) ($row['values'] ?? [])) === [])
            ->values()->all();

        $request->merge(['variants' => $rows]);   // re-indexed, so error keys match the rows shown again
        $validated = $request->validate(['variants' => ['array', 'max:50']] + VariantFields::rules('variants.*.'))['variants'] ?? [];

        $skus = array_filter(array_column($validated, 'sku'));
        if (count($skus) !== count(array_unique($skus))) {
            throw ValidationException::withMessages(['variants' => 'Each variation needs its own SKU.']);
        }

        $result = [];
        foreach ($validated as $i => $row) {
            $result[] = [
                'columns' => VariantFields::columns($row, filter_var($rows[$i]['is_active'] ?? '1', FILTER_VALIDATE_BOOLEAN)),
                'values' => VariantFields::valueIds($row['values'] ?? [], "variants.$i.values"),
            ];
        }

        return $result;
    }

    /** Names already used on other products, offered as suggestions so the list stays consistent. */
    private function specNames(): array
    {
        return ProductSpec::query()->select('name')->distinct()->orderBy('name')->limit(100)->pluck('name')
            ->merge(['Colour', 'Weight', 'Material', 'Dimensions', 'Warranty'])
            ->unique()->sort()->values()->all();
    }

    /** Replace the product's details with the submitted rows. Rows left completely empty are skipped. */
    private function syncSpecs(Product $product, Request $request): void
    {
        $rows = $request->validate([
            'specs' => ['nullable', 'array', 'max:30'],
            'specs.*.name' => ['nullable', 'string', 'max:100'],
            'specs.*.name_ar' => ['nullable', 'string', 'max:100'],
            'specs.*.value' => ['nullable', 'string', 'max:255'],
            'specs.*.value_ar' => ['nullable', 'string', 'max:255'],
        ])['specs'] ?? [];

        $clean = [];
        foreach (array_values($rows) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));
            if ($name === '' && $value === '') {
                continue;
            }
            if ($name === '' || $value === '') {
                throw ValidationException::withMessages(['specs' => 'Each detail needs both a name and a value.']);
            }
            $clean[] = [
                'name' => $name,
                'name_ar' => trim((string) ($row['name_ar'] ?? '')) ?: null,
                'value' => $value,
                'value_ar' => trim((string) ($row['value_ar'] ?? '')) ?: null,
                'sort_order' => count($clean),
            ];
        }

        $product->specs()->delete();
        if ($clean) {
            $product->specs()->createMany($clean);
        }
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'alpha_dash', 'max:255', Rule::unique('products', 'slug')->ignore($product?->id)],
            'short_description' => ['nullable', 'string', 'max:500'],
            'short_description_ar' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'description_ar' => ['nullable', 'string', 'max:10000'],
            'dispatch_time' => ['nullable', 'string', 'max:100'],
        ]);

        foreach (['is_available', 'is_hidden', 'featured', 'best_seller', 'new_arrival'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return $data;
    }
}
