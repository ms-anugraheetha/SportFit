<?php

namespace App\Services\Dashboard;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Dashboard\DateRange;

/**
 * Stock alerts and sales-based product lists. Stock figures are available = stock - reserved.
 * Inventory valuation is NOT provided: products have no cost price, and a selling-price total is not a valuation.
 */
class InventoryReport
{
    /** @return array{out:int,low:int,out_products:\Illuminate\Support\Collection,low_products:\Illuminate\Support\Collection} */
    public function stockAlerts(int $limit = 6): array
    {
        $out = Product::query()->outOfStock();
        $low = Product::query()->lowStock();

        return [
            'out' => (clone $out)->count(),
            'low' => (clone $low)->count(),
            'out_products' => (clone $out)->orderByDesc('updated_at')->limit($limit)->get(['id', 'name']),
            'low_products' => (clone $low)->with('variants:id,product_id,stock_quantity,reserved_quantity,low_stock_threshold,is_active')
                ->orderByDesc('updated_at')->limit($limit)->get(['id', 'name'])
                ->each(fn ($p) => $p->lowest_available = $p->variants->where('is_active', true)->map->available_quantity->filter(fn ($q) => $q > 0)->min()),
        ];
    }

    /**
     * Top sellers of the period by units (counted orders only).
     * @return \Illuminate\Support\Collection<int, object{product_id:int,name:string,units:int,revenue:int,slug:?string}>
     */
    public function bestSellers(DateRange $range, int $limit = 5)
    {
        $rows = Order::query()->counted()->placedBetween($range->fromUtc(), $range->toUtc())
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->selectRaw('order_items.product_id as product_id, max(order_items.product_name) as name, sum(order_items.quantity) as units, sum(order_items.total_price_minor) as revenue')
            ->groupBy('order_items.product_id')
            ->orderByDesc('units')->orderByDesc('revenue')->limit($limit)->get();

        $products = Product::withTrashed()->whereIn('id', $rows->pluck('product_id'))->get(['id', 'name', 'deleted_at'])->keyBy('id');

        // One query for all thumbnails: the primary image first, otherwise the first by sort order.
        $images = ProductImage::query()->whereIn('product_id', $rows->pluck('product_id'))
            ->orderByDesc('is_primary')->orderBy('sort_order')->get()->unique('product_id')->keyBy('product_id');

        return $rows->map(fn ($r) => (object) [
            'image' => isset($images[$r->product_id]) ? $images[$r->product_id]->url : null,
            'product_id' => (int) $r->product_id,
            'name' => $products[$r->product_id]->name ?? $r->name,
            'units' => (int) $r->units,
            'revenue' => (int) $r->revenue,
            'deleted' => ! isset($products[$r->product_id]) || $products[$r->product_id]->trashed(),
        ]);
    }

    /**
     * Products that are on sale (visible and available), were listed before the period began,
     * and had no counted order in it.
     * @return array{count:int,products:\Illuminate\Support\Collection}
     */
    public function unsold(DateRange $range, int $limit = 8): array
    {
        $query = Product::query()
            ->where('is_hidden', false)->where('is_available', true)
            ->where('created_at', '<', $range->fromUtc())
            ->whereNotExists(function ($q) use ($range) {
                $q->selectRaw('1')->from('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->whereColumn('order_items.product_id', 'products.id')
                    ->whereNull('orders.deleted_at')
                    ->whereIn('orders.order_status', ['confirmed', 'processing', 'shipped', 'delivered'])
                    ->where('orders.created_at', '>=', $range->fromUtc())->where('orders.created_at', '<', $range->toUtc());
            });

        return [
            'count' => (clone $query)->count(),
            'products' => (clone $query)->orderBy('name')->limit($limit)->get(['id', 'name']),
        ];
    }
}
