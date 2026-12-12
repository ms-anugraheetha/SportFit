<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Order screens for Owner and Order Staff (gate manage-orders, applied on the routes). */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $query = Order::query()->latest('id');

        if ($request->filled('q')) {
            $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.trim($request->input('q')).'%';
            $query->where(function ($q) use ($like, $term) {
                $q->where('order_number', $like, $term)
                    ->orWhere('email', $like, $term)
                    ->orWhere('shipping_full_name', $like, $term)
                    ->orWhere('shipping_phone', $like, $term);
            });
        }

        if ($request->filled('status') && OrderStatus::tryFrom($request->input('status'))) {
            $query->where('order_status', $request->input('status'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->input('to'));
        }

        return view('admin.orders.index', [
            'orders' => $query->paginate(20)->withQueryString(),
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'statusHistory.changedBy', 'payment', 'user', 'area']);

        $next = collect(OrderStatus::cases())->filter(fn ($s) => $order->order_status->canMoveTo($s));

        return view('admin.orders.show', compact('order', 'next'));
    }

    public function status(Request $request, Order $order, OrderService $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $to = OrderStatus::from($data['status']);

        if (! $order->order_status->canMoveTo($to)) {
            return back()->with('error', "An order that is {$order->order_status->label()} cannot be moved to {$to->label()}.");
        }

        // An online order that has not been paid can only be cancelled, never moved forward.
        if ($order->order_status === OrderStatus::PendingPayment && $order->payment?->payment_method === 'online' && $to !== OrderStatus::Cancelled) {
            return back()->with('error', 'This order is waiting for online payment. It can only be cancelled until the payment arrives.');
        }

        // The tracking number is saved first so the customer's status email already shows it.
        if (filled($data['tracking_number'] ?? null)) {
            $order->update(['tracking_number' => trim($data['tracking_number'])]);
        }

        $service->changeStatus($order, $to, $request->user(), $data['notes'] ?? null);

        return back()->with('success', "Order {$order->order_number} is now {$to->label()}.");
    }

    /** Cash on delivery: record that the cash was collected. Only after delivery, and only once. */
    public function cashReceived(Order $order): RedirectResponse
    {
        $payment = $order->payment;

        if ($order->order_status !== OrderStatus::Delivered || ! $payment || $payment->payment_method !== 'cod') {
            return back()->with('error', 'Cash can be recorded for cash-on-delivery orders once they are delivered.');
        }

        if ($payment->status === 'paid') {
            return back()->with('success', 'Cash was already recorded.');
        }

        $payment->update(['status' => 'paid', 'paid_at' => now()]);

        return back()->with('success', 'Cash received recorded.');
    }

    public function invoice(Order $order): View
    {
        $order->load('items');

        return view('invoices.show', ['order' => $order, 'shop' => Setting::shop()]);
    }
}
