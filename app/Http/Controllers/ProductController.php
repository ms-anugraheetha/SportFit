<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()->withRatings()
            ->where('is_hidden', false)
            ->where('is_available', true)
            ->with(['category', 'images', 'variants' => function ($q) {
                $q->where('is_active', true)->orderBy('price_minor');
            }]);

        // Category filter
        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->input('category'));
            });
        }

        // Search by name
        if ($request->filled('search')) {
            $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%' . $request->input('search') . '%';
            $query->where(function ($q) use ($like, $term) {
                $q->where('name', $like, $term)->orWhere('name_ar', $like, $term);
            });
        }

        // Sorting
        $sort = $request->input('sort', 'newest');
        match ($sort) {
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            'price_asc' => $query->orderBy(
                \App\Models\ProductVariant::select('price_minor')
                    ->whereColumn('product_id', 'products.id')
                    ->orderBy('price_minor')
                    ->limit(1)
            ),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::where('status', true)->orderBy('sort_order')->get();

        return view('products.index', compact('products', 'categories'));
    }

    public function show(string $slug)
    {
        $product = Product::withRatings()->where('slug', $slug)
            ->where('is_hidden', false)
            ->where('is_available', true)
            ->with([
                'category',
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