<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\HeroBanner;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $banners = HeroBanner::where('is_active', true)->orderBy('sort_order')->orderBy('id')->limit(1)->get();
        $banner = $banners->first();

        $categories = Category::where('status', true)->orderBy('sort_order')->orderBy('name')->get();

        $shelf = fn (string $flag) => Product::query()->withRatings()
            ->where('is_hidden', false)->where('is_available', true)->where($flag, true)
            ->with(['category', 'images', 'variants' => fn ($q) => $q->where('is_active', true)->orderBy('price_minor')])
            ->latest()->limit(8)->get();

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
