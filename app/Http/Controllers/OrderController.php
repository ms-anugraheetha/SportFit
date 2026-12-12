<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /** The order page is reached through an unguessable link (confirmation, emails, tracking lookup). */
    public function show(string $token)
    {
        $order = Order::where('access_token', $token)->with(['items', 'statusHistory'])->firstOrFail();

        return view('orders.show', compact('order'));
    }

    public function track()
    {
        return view('orders.track');
    }

    public function lookup(Request $request)
    {
        $data = $request->validate([
            'order_number' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $order = Order::where('order_number', strtoupper(trim($data['order_number'])))
            ->whereRaw('lower(email) = ?', [strtolower(trim($data['email']))])
            ->first();

        if (! $order) {
            return back()->withInput()->withErrors(['order_number' => __('We could not find an order with those details.')]);
        }

        return redirect()->route('orders.show', ['token' => $order->access_token]);
    }

    public function index(Request $request)
    {
        $orders = Order::where('user_id', $request->user()->id)->latest('id')->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function invoice(string $token)
    {
        $order = Order::where('access_token', $token)->with('items')->firstOrFail();

        return view('invoices.show', ['order' => $order, 'shop' => Setting::shop()]);
    }
}
