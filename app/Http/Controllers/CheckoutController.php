<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Exceptions\TotalChangedException;
use App\Models\Order;
use App\Services\AddressService;
use App\Services\CartService;
use App\Enums\OrderStatus;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Services\Payments\PaymentManager;
use App\Support\DeliveryAddress;
use App\Support\Input;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private CartService $carts, private CheckoutService $checkout, private PaymentManager $payments, private PaymentService $paymentService, private AddressService $addresses)
    {
    }

    /**
     * The step between the cart and the checkout form where guests choose to continue
     * as a guest, log in or create an account. Log in and register return to checkout.
     */
    public function start(Request $request)
    {
        // Logged-in customers skip the choice; checkout itself deals with an empty cart or no way to pay.
        if ($request->user() || $this->carts->count() === 0 || $this->payments->methods() === []) {
            return redirect()->route('checkout.create');
        }

        $then = $request->query('then');
        if (in_array($then, ['login', 'register'], true)) {
            return redirect()->setIntendedUrl(route('checkout.create'))->route($then);
        }

        return view('checkout.start');
    }

    public function create(Request $request)
    {
        $items = $this->carts->items($this->carts->current());

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', __('Your cart is empty.'));
        }

        // The cart page explains it.
        if ($this->payments->methods() === []) {
            return redirect()->route('cart.index');
        }

        $problem = $items->first(fn ($i) => ! $this->carts->isPurchasable($i->productVariant) || $i->quantity > $i->productVariant->available_quantity);
        if ($problem) {
            return redirect()->route('cart.index')->with('error', __('Some items in your cart are no longer available. Please review them.'));
        }

        $subtotal = $items->sum(fn ($i) => $i->productVariant->price_minor * $i->quantity);

        $user = $request->user();
        $saved = $user
            ? $user->addresses()->with('area')->orderByDesc('is_default')->latest('id')->get()
            : collect();

        // Returning customers get their default address filled in, or their last delivery details if none is saved.
        $last = $user ? Order::where('user_id', $user->id)->latest('id')->first() : null;
        $prefill = $saved->first()?->formValues() ?? [
            'full_name' => $last?->shipping_full_name ?? $user?->name,
            'phone' => $last?->shipping_phone ?? $user?->phone,
            'area_id' => $last?->area_id,
            'block' => $last?->shipping_block,
            'street' => $last?->shipping_address_line_1,
            'building' => $last?->shipping_address_line_2,
            'landmark' => $last?->shipping_landmark,
        ];

        return view('checkout.create', [
            'items' => $items,
            'subtotal' => $subtotal,
            'saved' => $saved,
            'prefill' => $prefill,
            'email' => $last?->email ?? $user?->email,
            'canSaveAddress' => $user && $saved->count() < $this->addresses->limit(),
            'idempotencyKey' => (string) Str::uuid(),
            'methods' => $this->payments->methods(),
        ]);
    }

    public function store(Request $request)
    {
        $methods = $this->payments->methods();
        if ($methods === []) {
            return redirect()->route('cart.index');
        }

        DeliveryAddress::tidy($request);
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
            'address_label' => Input::tidy($request->input('address_label')) ?: null,
        ]);

        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:64'],
            'email' => ['required', 'email:rfc', 'max:255'],
            ...DeliveryAddress::rules(),
            'address_label' => Input::addressRules(30, false),
            'notes' => ['nullable', 'string', 'max:1000'],
            // The total the customer was looking at (fils). Only compared with the real one, never charged.
            'seen_total' => ['nullable', 'integer'],
            'payment_method' => ['required', Rule::in($methods)],
        ], DeliveryAddress::messages() + [
            'address_label.regex' => __('Please use letters and numbers only.'),
            'payment_method.*' => __('This way to pay is not available. Please choose another one.'),
        ]);

        // Store the phone as plain digits with the country code left off.
        $data['phone'] = Input::kuwaitLocal($data['phone']);

        try {
            $order = $this->checkout->placeOrder($data, $data['idempotency_key'], $request->user());
        } catch (TotalChangedException $e) {
            return redirect()->route('checkout.create')->withInput()->with('error', $e->getMessage());
        } catch (CheckoutException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        // Only for a new order: a repeated submit returns the first order and must not save again.
        if ($order->wasRecentlyCreated && $request->user() && $request->boolean('save_address')) {
            try {
                $this->addresses->create($request->user(), $data, $data['address_label'] ?? null);
            } catch (\Throwable $e) {
                report($e);   // the order is already placed; a failed extra must not look like a failed order
            }
        }

        $show = redirect()->route('orders.show', ['token' => $order->access_token]);

        if ($order->order_status === OrderStatus::PendingPayment) {
            try {
                return redirect()->away($this->paymentService->start($order));
            } catch (\Throwable $e) {
                report($e);

                return $show->with('error', __('We could not open the payment page. You can try again from here.'));
            }
        }

        return $show->with('success', __('Thank you! Your order has been placed.'));
    }
}
