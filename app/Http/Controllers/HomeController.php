<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\HeroBanner;
use App\Models\Product;
use App\Support\StorefrontCache;

class HomeController extends Controller
{
    public function index()
    {
        // The banner and shelves are the same for every visitor: cached briefly (the cards carry stock labels)
        // and dropped at once when anything is saved in admin.
        $banners = StorefrontCache::remember('home:banner', StorefrontCache::SHELF_SECONDS,
            fn () => HeroBanner::where('is_active', true)->orderBy('sort_order')->orderBy('id')->limit(1)->get());
        $banner = $banners->first();

        $categories = Category::storefrontList();

        $shelf = fn (string $flag) => StorefrontCache::remember("home:shelf:{$flag}", StorefrontCache::SHELF_SECONDS,
            fn () => Product::query()->withRatings()
                ->where('is_hidden', false)->where('is_available', true)->where($flag, true)
                ->with(['category.parent', 'images', 'variants' => fn ($q) => $q->where('is_active', true)->orderBy('price_minor')])
                ->latest()->limit(8)->get());

        return view('home', [
            'banner' => $banner,
            'banners' => $banners,
            'categories' => $categories,
            'featured' => $shelf('featured'),
            'sections' => [
                __('New Arrivals') => $shelf('new_arrival'),
                __('Best Sellers') => $shelf('best_seller'),
            ],
        ]);
    }
}
