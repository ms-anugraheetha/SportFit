<?php

namespace App\Services\Dashboard;

use App\Enums\OrderStatus;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Review;
use Illuminate\Support\Collection;

/**
 * A "recent events" list assembled from records that already exist (orders, order status history,
 * paid payments, reviews, enquiries). It is NOT an audit log: catalogue, settings, price and staff
 * changes are not recorded anywhere, so they cannot appear here.
 */
class ActivityFeed
{
    /** @return Collection<int, array{at:\Carbon\CarbonInterface,kind:string,text:string,url:?string}> */
    public function recent(int $limit = 12): Collection
    {
        $events = collect();

        Order::query()->latest('id')->limit($limit)->get(['id', 'order_number', 'shipping_full_name', 'total_minor', 'created_at'])
            ->each(fn ($o) => $events->push([
                'at' => $o->created_at, 'kind' => 'order',
                'text' => "Order {$o->order_number} placed by {$o->shipping_full_name}",
                'url' => route('admin.orders.show', $o->id),
            ]));

        OrderStatusHistory::query()->with(['order:id,order_number', 'changedBy:id,first_name,last_name'])
            ->latest('id')->limit($limit)->get()
            ->each(function ($h) use ($events) {
                if (! $h->order) {
                    return;
                }
                $status = OrderStatus::tryFrom((string) $h->status)?->label() ?? (string) $h->status;
                $by = $h->changedBy?->name ?: 'the system';
                $events->push([
                    'at' => $h->created_at, 'kind' => 'status',
                    'text' => "Order {$h->order->order_number} set to {$status} by {$by}",
                    'url' => route('admin.orders.show', $h->order_id),
                ]);
            });

        Payment::query()->with('order:id,order_number')->where('status', 'paid')->whereNotNull('paid_at')
            ->latest('paid_at')->limit(5)->get()
            ->each(fn ($p) => $p->order && $events->push([
                'at' => $p->paid_at, 'kind' => 'payment',
                'text' => "Payment received for order {$p->order->order_number}",
                'url' => route('admin.orders.show', $p->order_id),
            ]));

        Review::query()->with('product:id,name')->latest('id')->limit(5)->get()
            ->each(fn ($r) => $events->push([
                'at' => $r->created_at, 'kind' => 'review',
                'text' => "{$r->rating}-star review by {$r->reviewer_name}".($r->product ? " on {$r->product->name}" : ''),
                'url' => route('admin.reviews.index', ['status' => $r->status ?: 'pending']),
            ]));

        Enquiry::query()->latest('id')->limit(5)->get()
            ->each(fn ($e) => $events->push([
                'at' => $e->created_at, 'kind' => 'enquiry',
                'text' => "{$e->type_label} from {$e->name}",
                'url' => route('admin.enquiries.show', $e->id),
            ]));

        return $events->filter(fn ($e) => $e['at'] !== null)->sortByDesc(fn ($e) => $e['at']->getTimestamp())->take($limit)->values();
    }
}
