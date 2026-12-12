<?php

namespace App\Services\Dashboard;

use App\Models\Order;
use App\Models\User;
use App\Support\Dashboard\DateRange;

/**
 * Customer figures. A buyer is identified by lower-cased order email, so guests and account holders are both covered.
 *  - New buyer: first counted order falls inside the window.
 *  - Returning buyer: bought in the window and also had a counted order before it.
 * Registered accounts are users without a staff role.
 */
class CustomerReport
{
    /** @return array{buyers:int,new:int,returning:int,repeat_rate:?float,accounts:int,accounts_before:int} */
    public function summary(DateRange $range): array
    {
        $buyers = (int) $this->buyers($range)->selectRaw('count(distinct lower(orders.email)) as n')->value('n');
        $returning = (int) $this->buyers($range)
            ->selectRaw('count(distinct lower(orders.email)) as n')
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('orders as earlier')
                ->whereRaw('lower(earlier.email) = lower(orders.email)')
                ->whereNull('earlier.deleted_at')
                ->whereIn('earlier.order_status', ['confirmed', 'processing', 'shipped', 'delivered'])
                ->where('earlier.created_at', '<', $range->fromUtc()))
            ->value('n');

        return [
            'buyers' => $buyers,
            'new' => $buyers - $returning,
            'returning' => $returning,
            'repeat_rate' => $buyers > 0 ? round($returning / $buyers * 100, 1) : null,
            'accounts' => User::whereNull('role')->where('created_at', '>=', $range->fromUtc())->where('created_at', '<', $range->toUtc())->count(),
            'accounts_before' => User::whereNull('role')->where('created_at', '>=', $range->prevFromUtc())->where('created_at', '<', $range->prevToUtc())->count(),
        ];
    }

    /**
     * Highest-spending buyers in the window.
     * @return \Illuminate\Support\Collection<int, object{name:?string,email:string,orders:int,spent:int}>
     */
    public function topBuyers(DateRange $range, int $limit = 5)
    {
        return $this->buyers($range)
            ->selectRaw('lower(orders.email) as email, max(orders.shipping_full_name) as name, count(*) as orders, sum(orders.total_minor) as spent')
            ->groupByRaw('lower(orders.email)')->orderByDesc('spent')->limit($limit)->get()
            ->map(fn ($r) => (object) ['name' => $r->name, 'email' => $r->email, 'orders' => (int) $r->orders, 'spent' => (int) $r->spent]);
    }

    private function buyers(DateRange $range)
    {
        return Order::query()->counted()->placedBetween($range->fromUtc(), $range->toUtc());
    }
}
