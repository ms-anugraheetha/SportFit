<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Cart;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Admin\AdminTestCase;

/** Shared helper: place a real order through the checkout, the way a customer would. */
abstract class OrderTestCase extends AdminTestCase
{
    protected function placeOrder(string $email = 'buyer@example.com', int $stock = 10, int $qty = 2, ?ProductVariant $variant = null, string $method = 'cod'): array
    {
        Mail::fake();
        $variant ??= $this->variant($this->product('Item'.uniqid()), ['stock_quantity' => $stock, 'sku' => 'S-'.uniqid()]);
        $token = str_pad(uniqid('t'), 40, 'x');
        $cart = Cart::create(['session_id' => $token]);
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => $qty]);
        $area = Area::create(['governorate' => 'Hawalli', 'name' => 'Area'.uniqid(), 'fee_minor' => 1500, 'is_active' => true]);

        $this->withCookie(CartService::COOKIE, $token)->post('/en/checkout', [
            'idempotency_key' => 'k-'.uniqid(),
            'full_name' => 'Fatima Ali', 'email' => $email, 'phone' => '55512345',
            'area_id' => $area->id, 'block' => '4', 'street' => 'Street 12', 'building' => 'House 7',
            'payment_method' => $method,
        ]);

        return [Order::latest('id')->firstOrFail(), $variant];
    }
}
