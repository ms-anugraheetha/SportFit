<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    private const PER_PAGE = 12;

    private const SORTS = ['newest', 'price_asc', 'price_desc', 'name_asc', 'name_desc', 'brand_asc'];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:200'],
            'brand' => ['nullable', 'array', 'max:50'],
            'brand.*' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', 'string', 'in:'.implode(',', self::SORTS)],
            'availability' => ['nullable', 'in:in_stock'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        $categories = Category::storefrontList();   // main categories, each with its visible subcategories
        $activeCategory = Category::storefrontFind($filters['category'] ?? null);

        $query = Product::query()->withRatings()
            ->where('is_hidden', false)
            ->where('is_available', true)
            ->with(['category', 'images', 'variants' => function ($q) {
                $q->where('is_active', true)->orderBy('price_minor');
            }]);

        // A main category also shows its subcategories' products. An unknown or hidden category shows nothing.
        $categoryIds = null;
        if (filled($filters['category'] ?? null)) {
            if ($activeCategory) {
                $ids = $activeCategory->isSubcategory() ? collect() : $activeCategory->children->pluck('id');
                $categoryIds = $ids->push($activeCategory->id)->all();
                $query->whereIn('category_id', $categoryIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        // Brands: any of the ticked ones. An unknown brand matches nothing.
        $activeBrands = array_values(array_unique(array_filter($filters['brand'] ?? [], 'filled')));
        if ($activeBrands) {
            $query->whereIn('brand_id', Brand::select('id')->whereIn('slug', $activeBrands));
        }

        if (filled($filters['search'] ?? null)) {
            $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.addcslashes($filters['search'], '%_\\').'%';
            $query->where(function ($q) use ($like, $term) {
                $q->where('name', $like, $term)->orWhere('name_ar', $like, $term);
            });
        }

        // Price (typed in KWD): a product matches when one of its active variations is in range.
        $min = filled($filters['min_price'] ?? null) ? Money::toMinor($filters['min_price']) : null;
        $max = filled($filters['max_price'] ?? null) ? Money::toMinor($filters['max_price']) : null;
        if ($min !== null || $max !== null) {
            $query->whereHas('variants', function ($q) use ($min, $max) {
                $q->where('is_active', true);
                if ($min !== null) {
                    $q->where('price_minor', '>=', $min);
                }
                if ($max !== null) {
                    $q->where('price_minor', '<=', $max);
                }
            });
        }

        if (($filters['availability'] ?? null) === 'in_stock') {
            $query->whereHas('variants', fn ($q) => $q->where('is_active', true)->whereRaw('stock_quantity - reserved_quantity > 0'));
        }

        $lowestPrice = ProductVariant::select('price_minor')
            ->whereColumn('product_id', 'products.id')->where('is_active', true)
            ->orderBy('price_minor')->limit(1);

        $sort = $filters['sort'] ?? 'newest';
        match ($sort) {
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            // Products without a brand come last.
            'brand_asc' => $query->orderByRaw('case when brand_id is null then 1 else 0 end')
                ->orderBy(Brand::select('name')->whereColumn('brands.id', 'products.brand_id'))->orderBy('name')->orderBy('id'),
            'price_asc' => $query->orderBy($lowestPrice, 'asc')->orderBy('id'),
            'price_desc' => $query->orderBy($lowestPrice, 'desc')->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        $products = $query->paginate(self::PER_PAGE)->withQueryString();

        // "Show more" fetches the next page as HTML cards and adds them to the grid.
        if ($request->ajax()) {
            return response()->json([
                'html' => view('products._cards', compact('products'))->render(),
                'next' => $products->nextPageUrl(),
                'shown' => $products->firstItem() ? $products->lastItem() : 0,
            ]);
        }

        // Only brands found in this category, plus any ticked one so it can always be unticked.
        $brands = Brand::storefrontList($categoryIds);
        if ($missing = array_diff($activeBrands, $brands->pluck('slug')->all())) {
            $brands = $brands->concat(Brand::storefrontList()->whereIn('slug', $missing))->sortBy('name')->values();
        }

        return view('products.index', compact('products', 'categories', 'activeCategory', 'brands', 'activeBrands', 'sort'));
    }

    public function show(string $slug)
    {
        $product = Product::withRatings()->where('slug', $slug)
            ->where('is_hidden', false)
            ->where('is_available', true)
            ->with([
                'category.parent',
                'brand',
                'specs',
                'variants' => fn ($q) => $q->where('is_active', true)->orderBy('price_minor')->with('attributeValues'),
                'images' => fn ($q) => $q->orderBy('sort_order'),
                'reviews' => fn ($q) => $q->where('status', 'approved')->with('images')->latest(),
            ])
            ->firstOrFail();

        $related = Product::withRatings()->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_hidden', false)->where('is_available', true)
            ->with(['category', 'images', 'variants' => fn ($q) => $q->where('is_active', true)->orderBy('price_minor')])
            ->latest()->limit(4)->get();

        return view('products.show', compact('product', 'related'));
    }
}