<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [];

        if (auth()->user()->can('manage-catalogue')) {
            $stats = [
                'products' => Product::count(),
                'categories' => Category::count(),
                'low_stock' => ProductVariant::where('is_active', true)
                    ->whereRaw('stock_quantity - reserved_quantity > 0')
                    ->whereRaw('stock_quantity - reserved_quantity <= low_stock_threshold')
                    ->count(),
                'out_of_stock' => ProductVariant::where('is_active', true)->whereRaw('stock_quantity - reserved_quantity <= 0')->count(),
            ];
        }

        return view('admin.dashboard', compact('stats'));
    }
}
