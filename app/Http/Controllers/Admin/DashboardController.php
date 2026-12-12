<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Review;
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

        $orderStats = [];
        $recentOrders = collect();
        $recentEnquiries = collect();

        if (auth()->user()->can('manage-orders')) {
            $orderStats = [
                'to_process' => Order::whereIn('order_status', [OrderStatus::Confirmed->value, OrderStatus::PendingPayment->value])->count(),
                'to_ship' => Order::where('order_status', OrderStatus::Processing->value)->count(),
                'pending_reviews' => Review::where('status', 'pending')->count(),
                'new_enquiries' => Enquiry::where('status', 'new')->count(),
                // "Today" and "this month" follow the shop's display timezone, not UTC.
                'today' => Order::where('order_status', '!=', OrderStatus::Cancelled->value)
                    ->where('created_at', '>=', now(config('sportfit.display_timezone'))->startOfDay()->utc())->count(),
                'month' => Order::where('order_status', '!=', OrderStatus::Cancelled->value)
                    ->where('created_at', '>=', now(config('sportfit.display_timezone'))->startOfMonth()->utc())->count(),
            ];
            $recentOrders = Order::latest('id')->limit(6)->get();
            $recentEnquiries = Enquiry::latest('id')->limit(4)->get();
        }

        return view('admin.dashboard', compact('stats', 'orderStats', 'recentOrders', 'recentEnquiries'));
    }
}
