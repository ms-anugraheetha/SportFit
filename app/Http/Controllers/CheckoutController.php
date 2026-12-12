<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Models\Area;
use App\Models\Order;
use App\Services\CartService;
use App\Enums\OrderStatus;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use App\Services\Payments\PaymentManager;
use App\Support\Input;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private CartService $carts, private CheckoutService $checkout, private PaymentManager $payments, private PaymentService $paymentService)
    {
    }

    public function create(Request $request)
    {
        $cart = $this->carts->current();
        $items = $cart
            ? $cart->items()->with(['productVariant.product', 'productVariant.attributeValues'])->get()
            : collect();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', __('Your cart is empty.'));
        }

        $problem = $items->first(fn ($i) => ! $this->carts->isPurchasable($i->productVariant) || $i->quantity > $i->productVariant->available_quantity);
        if ($problem) {
            return redirect()->route('cart.index')->with('error', __('Some items in your cart are no longer available. Please review them.'));
        }

        $subtotal = $items->sum(fn ($i) => $i->productVariant->price_minor * $i->quantity);

        $areas = Area::active()->orderBy('governorate')->orderBy('sort_order')->orderBy('name')->get()->groupBy('governorate');

        // Returning customers get their last delivery details filled in.
        $last = $request->user()
            ? Order::where('user_id', $request->user()->id)->latest('id')->first()
            : null;

        return view('checkout.create', [
            'items' => $items,
            'subtotal' => $subtotal,
            'areas' => $areas,
            'last' => $last,
            'idempotencyKey' => (string) Str::uuid(),
            'onlineEnabled' => $this->payments->enabled(),
        ]);
    }

    public function store(Request $request)
    {
        // Customers type phone numbers with spaces or dashes; check the digits only.
        $request->merge([
            'phone' => Input::cleanPhone($request->input('phone')),
            'full_name' => Input::tidy($request->input('full_name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'block' => Input::tidy($request->input('block')),
            'street' => Input::tidy($request->input('street')),
            'building' => Input::tidy($request->input('building')),
            'landmark' => Input::tidy($request->input('landmark')) ?: null,
        ]);

        $data = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:64'],
            'full_name' => Input::nameRules(),
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => ['required', 'string', 'regex:'.Input::KUWAIT_PHONE_PATTERN],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where('is_active', true)],
            'block' => Input::addressRules(50),
            'street' => Input::addressRules(),
            'building' => Input::addressRules(),
            'landmark' => Input::addressRules(255, false),
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in($this->payments->enabled() ? ['cod', 'online'] : ['cod'])],
        ], [
            'area_id.exists' => __('Please choose a delivery area.'),
            'phone.regex' => __('Please enter a valid Kuwait phone number (8 digits).'),
            'full_name.regex' => __('Please enter a valid name.'),
            'block.regex' => __('Please use letters and numbers only.'),
            'street.regex' => __('Please use letters and numbers only.'),
            'building.regex' => __('Please use letters and numbers only.'),
            'landmark.regex' => __('Please use letters and numbers only.'),
        ]);

        // Store the phone as plain digits with the country code left off.
        $data['phone'] = Input::kuwaitLocal($data['phone']);

        try {
            $order = $this->checkout->placeOrder($data, $data['idempotency_key'], $request->user());
        } catch (CheckoutException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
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
