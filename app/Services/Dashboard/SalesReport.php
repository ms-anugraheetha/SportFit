<?php

namespace App\Services\Dashboard;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Dashboard\DateRange;
use Illuminate\Support\Facades\DB;

/**
 * Sales figures for the dashboard (all amounts are whole fils).
 *
 * Revenue ("sales") = sum of orders.total_minor (items plus delivery) for orders that count as sales
 * (Order::scopeCounted), by the date the order was placed, in the shop's timezone.
 * Not counted: Cancelled, Pending Payment. There is no refund record in the system (refunds are manual),
 * so refunds cannot be subtracted: an order refunded after delivery still counts until staff cancel it.
 * "Collected" = payments marked paid (online payment, or cash recorded after COD delivery), by paid_at,
 * excluding cancelled orders.
 */
class SalesReport
{
    /** @return array{revenue:int,orders:int,aov:?int} */
    public function totals(DateRange $range, bool $previous = false): array
    {
        $row = Order::query()->counted()
            ->placedBetween($previous ? $range->prevFromUtc() : $range->fromUtc(), $previous ? $range->prevToUtc() : $range->toUtc())
            ->selectRaw('count(*) as orders, coalesce(sum(orders.total_minor), 0) as revenue')
            ->first();

        $orders = (int) $row->orders;
        $revenue = (int) $row->revenue;

        return ['revenue' => $revenue, 'orders' => $orders, 'aov' => $orders > 0 ? (int) round($revenue / $orders) : null];
    }

    /** Current and previous-equivalent totals plus the percentage change (null when there is nothing to compare to). */
    public function compare(DateRange $range): array
    {
        $now = $this->totals($range);
        $before = $this->totals($range, true);

        return [
            'now' => $now,
            'before' => $before,
            'revenue_change' => self::change($now['revenue'], $before['revenue']),
            'orders_change' => self::change($now['orders'], $before['orders']),
            'aov_change' => self::change($now['aov'] ?? 0, $before['aov'] ?? 0),
        ];
    }

    public static function change(int|float $now, int|float $before): ?float
    {
        return $before > 0 ? round((($now - $before) / $before) * 100, 1) : null;
    }

    /** Money actually received in the window (paid payments of orders that are not cancelled). */
    public function collected(DateRange $range): int
    {
        return (int) Payment::query()
            ->join('orders', 'orders.id', '=', 'payments.order_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.order_status', '!=', OrderStatus::Cancelled->value)
            ->where('payments.status', 'paid')
            ->where('payments.paid_at', '>=', $range->fromUtc())->where('payments.paid_at', '<', $range->toUtc())
            ->sum('payments.amount_minor');
    }

    /**
     * Revenue and order count per bucket (hour, day, week or month), zero-filled.
     * @return array<string, array{label:string,revenue:int,orders:int}>
     */
    public function trend(DateRange $range): array
    {
        $rows = Order::query()->counted()
            ->placedBetween($range->fromUtc(), $range->toUtc())
            ->selectRaw($this->bucketSql($range).' as bucket, count(*) as orders, sum(orders.total_minor) as revenue')
            ->groupBy('bucket')
            ->get()->keyBy('bucket');

        $series = [];
        foreach ($range->bucketKeys() as $key) {
            $row = $rows->get($key);
            $series[$key] = ['label' => $range->labelFor($key), 'revenue' => (int) ($row->revenue ?? 0), 'orders' => (int) ($row->orders ?? 0)];
        }

        return $series;
    }

    /**
     * All orders placed in the window by status, including cancelled and pending ones (this is a status mix, not revenue).
     * @return array<string,int> status value => count, in lifecycle order
     */
    public function statusMix(DateRange $range): array
    {
        $counts = Order::query()->placedBetween($range->fromUtc(), $range->toUtc())
            ->selectRaw('orders.order_status as status, count(*) as total')->groupBy('orders.order_status')
            ->pluck('total', 'status');

        $mix = [];
        foreach (OrderStatus::cases() as $status) {
            $mix[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $mix;
    }

    /** Ways to group the "Revenue by category" card. */
    public const SALES_VIEWS = ['main' => 'Main categories', 'sub' => 'Subcategories', 'product' => 'Products'];

    /**
     * Sales by category: item totals (excluding delivery) of counted orders, top 8 rows.
     *  - main:    by main category; subcategory sales roll up into their main category.
     *  - sub:     by the category a product is in ("Cardio > Treadmills"; a product placed directly
     *             in a main category shows under that main category's name).
     *  - product: by product, optionally only the products in one category (a main category
     *             includes its subcategories).
     * Each row carries `category_id` (main/sub) or `product_id` (product) so the card can link onwards.
     * @return array<int, array{name:string,revenue:int,units:int,category_id?:int,product_id?:int}>
     */
    public function categorySales(DateRange $range, string $by = 'main', ?int $categoryId = null): array
    {
        $query = Order::query()->counted()
            ->placedBetween($range->fromUtc(), $range->toUtc())
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->join('categories as c', 'c.id', '=', 'products.category_id')
            ->leftJoin('categories as p', 'p.id', '=', 'c.parent_id');

        $totals = 'sum(order_items.total_price_minor) as revenue, sum(order_items.quantity) as units';

        match ($by) {
            'sub' => $query->selectRaw("c.id as id, c.name as name, p.name as parent_name, {$totals}")
                ->groupBy('c.id', 'c.name', 'p.name'),
            'product' => $query->selectRaw("products.id as id, products.name as name, {$totals}")
                ->when($categoryId, fn ($q) => $q->where(fn ($w) => $w->where('c.id', $categoryId)->orWhere('c.parent_id', $categoryId)))
                ->groupBy('products.id', 'products.name'),
            default => $query->selectRaw("coalesce(p.id, c.id) as id, coalesce(p.name, c.name) as name, {$totals}")
                ->groupByRaw('coalesce(p.id, c.id), coalesce(p.name, c.name)'),
        };

        return $query->orderByDesc('revenue')->limit(8)->get()
            ->map(fn ($r) => [
                'name' => $by === 'sub' && $r->parent_name ? $r->parent_name.' > '.$r->name : (string) $r->name,
                'revenue' => (int) $r->revenue,
                'units' => (int) $r->units,
                ($by === 'product' ? 'product_id' : 'category_id') => (int) $r->id,
            ])
            ->all();
    }

    /** SQL that turns orders.created_at (UTC) into a bucket key in the shop's timezone. */
    private function bucketSql(DateRange $range): string
    {
        $tz = DateRange::timezone();
        if (! preg_match('/^[A-Za-z0-9_\/+\-]+$/', $tz)) {
            throw new \RuntimeException('Invalid display timezone.');
        }

        $weekStart = (int) config('sportfit.week_starts_on', 0);

        if (DB::getDriverName() === 'pgsql') {
            $local = "(orders.created_at AT TIME ZONE 'UTC' AT TIME ZONE '{$tz}')";
            if ($range->bucket === 'week') {
                // Local date minus the days since the configured week start.
                return "to_char({$local}::date - ((extract(dow from {$local})::int - {$weekStart} + 7) % 7), 'YYYY-MM-DD')";
            }

            $format = match ($range->bucket) { 'hour' => 'YYYY-MM-DD HH24', 'month' => 'YYYY-MM', default => 'YYYY-MM-DD' };

            return "to_char(orders.created_at AT TIME ZONE 'UTC' AT TIME ZONE '{$tz}', '{$format}')";
        }

        // SQLite (tests): the shop's current offset. Exact for zones without daylight saving, such as Kuwait.
        $offset = (int) $range->from->getOffset();
        $shift = sprintf('%+d', $offset).' seconds';
        if ($range->bucket === 'week') {
            return "date(orders.created_at, '{$shift}', '-' || ((cast(strftime('%w', orders.created_at, '{$shift}') as integer) - {$weekStart} + 7) % 7) || ' days')";
        }

        $format = match ($range->bucket) { 'hour' => '%Y-%m-%d %H', 'month' => '%Y-%m', default => '%Y-%m-%d' };

        return "strftime('{$format}', orders.created_at, '" . sprintf('%+d', $offset) . " seconds')";
    }
}
