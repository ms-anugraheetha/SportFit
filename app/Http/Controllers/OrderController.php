<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Services\PaymentService;
use App\Models\Setting;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /** The order page is reached through an unguessable link (confirmation, emails, tracking lookup). */
    public function show(string $token, PaymentService $payments)
    {
        $order = Order::where('access_token', $token)->with(['items', 'statusHistory', 'payment'])->firstOrFail();

        // Back from the payment page before the webhook arrived? Ask the gateway now.
        if ($order->order_status === OrderStatus::PendingPayment && $payments->reconcileOrder($order) !== null) {
            $order = Order::where('access_token', $token)->with(['items', 'statusHistory', 'payment'])->firstOrFail();
        }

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

    /** Retry paying for an online order while its stock hold is still running. */
    public function pay(string $token, PaymentService $payments)
    {
        $order = Order::where('access_token', $token)->with('payment')->firstOrFail();

        try {
            return redirect()->away($payments->start($order));
        } catch (CheckoutException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', __('We could not open the payment page. Please try again.'));
        }
    }
}
