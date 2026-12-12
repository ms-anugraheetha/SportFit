<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductSpec;
use App\Models\Setting;
use App\Support\Slug;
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
            ->when($stock === 'out', fn ($query) => $query->whereDoesntHave('variants', fn ($v) => $v->whereRaw('stock_quantity - reserved_quantity > 0')))
            ->when($stock === 'low', fn ($query) => $query->whereHas('variants', fn ($v) => $v->whereRaw('stock_quantity - reserved_quantity > 0')->whereRaw('stock_quantity - reserved_quantity <= low_stock_threshold')))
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
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = Slug::unique(Product::class, ($data['slug'] ?? null) ?: $data['name']);

        $product = DB::transaction(function () use ($data, $request) {
            $product = Product::create($data);
            $this->syncSpecs($product, $request);

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Product created. Add variations and images below.');
    }

    public function edit(Product $product): View
    {
        $product->load(['variants.attributeValues', 'images', 'specs']);

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->orderBy('name')->get(),
            'specNames' => $this->specNames(),
            'attributes' => ProductAttribute::with('values')->orderBy('sort_order')->orderBy('name')->get(),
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
