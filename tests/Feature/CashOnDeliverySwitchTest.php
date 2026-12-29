<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Mail\OrderPlacedMail;
use App\Models\Area;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Setting;
use App\Services\CartService;

class CashOnDeliverySwitchTest extends OrderTestCase
{
    private const TOKEN = 'dddddddddddddddddddddddddddddddddddddddd';

    private function connectGateway(): void
    {
        config(['sportfit.payments.gateway' => 'fake', 'sportfit.payments.webhook_secret' => 's']);
    }

    private function fillCart(): void
    {
        $variant = $this->variant($this->product('Bench'), ['stock_quantity' => 5, 'sku' => 'COD-1']);
        Cart::create(['session_id' => self::TOKEN])->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);
        $this->withCookie(CartService::COOKIE, self::TOKEN);
    }

    private function order(string $method)
    {
        $area = Area::create(['governorate' => 'Hawalli', 'name' => 'A'.uniqid(), 'fee_minor' => 0, 'is_active' => true]);

        return $this->post('/en/checkout', [
            'idempotency_key' => uniqid(), 'full_name' => 'A B', 'email' => 'a@b.com', 'phone' => '55512345', 'area_id' => $area->id,
            'block' => '1', 'street' => '2', 'building' => '3', 'payment_method' => $method,
        ]);
    }

    private function save(array $settings)
    {
        return $this->actingAs($this->staff(Role::Owner))->put('/admin/settings', ['max_product_images' => 8] + $settings);
    }

    public function test_it_is_on_by_default_and_only_the_owner_can_change_it(): void
    {
        $this->assertTrue(Setting::cashOnDeliveryEnabled());
        $this->actingAs($this->staff(Role::OrderStaff))->put('/admin/settings', ['max_product_images' => 8, 'cod_enabled' => 0])->assertForbidden();

        $this->connectGateway();
        $this->save(['cod_enabled' => 0])->assertSessionHasNoErrors();
        $this->assertFalse(Setting::cashOnDeliveryEnabled());

        $this->save([])->assertSessionHasNoErrors();   // a form without the box changes nothing
        $this->assertFalse(Setting::cashOnDeliveryEnabled());

        $this->save(['cod_enabled' => 1])->assertSessionHasNoErrors();
        $this->assertTrue(Setting::cashOnDeliveryEnabled());
    }

    public function test_it_cannot_be_switched_off_without_online_payment(): void
    {
        $this->save(['cod_enabled' => 0])->assertSessionHasErrors('cod_enabled');
        $this->assertTrue(Setting::cashOnDeliveryEnabled());
        $this->get('/admin/settings')->assertOk()->assertSee('has to stay on');
    }

    public function test_switched_off_customers_can_only_pay_online(): void
    {
        $this->connectGateway();
        $this->fillCart();
        $this->get('/en/checkout')->assertOk()->assertSee('Cash on delivery')->assertSee('Pay online');

        Setting::put('cod_enabled', '0');
        $this->get('/en/checkout')->assertOk()->assertDontSee('Cash on delivery')->assertSee('Pay online')
            ->assertSee('name="payment_method" value="online"', false);
        $this->get('/en/products/'.\App\Models\Product::firstOrFail()->slug)->assertOk()->assertDontSee('Cash on delivery');

        // A checkout page opened before the switch.
        $this->order('cod')->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::count());

        $this->order('online')->assertSessionHasNoErrors();
        $this->assertSame('online', Order::firstOrFail()->payment->payment_method);
    }

    public function test_with_no_way_to_pay_the_cart_says_so_and_no_order_is_taken(): void
    {
        Setting::put('cod_enabled', '0');
        $this->fillCart();

        $this->get('/en/cart')->assertOk()->assertSee('We cannot take orders online right now.')->assertDontSee('/en/checkout');
        $this->get('/ar/cart')->assertOk()->assertSee('لا يمكننا استقبال الطلبات');
        $this->get('/en/checkout')->assertRedirect('/en/cart');
        $this->get('/en/checkout/start')->assertRedirect('/en/checkout');
        $this->order('cod')->assertRedirect('/en/cart');
        $this->assertSame(0, Order::count());

        $this->save(['shop_name' => 'SportFit'])->assertSessionHasNoErrors();   // other settings can still be saved
        $this->get('/admin/settings')->assertSee('Customers cannot order');
    }

    public function test_the_email_and_invoice_name_the_real_payment_method(): void
    {
        [$cash] = $this->placeOrder();
        $this->connectGateway();
        [$online] = $this->placeOrder('buyer@example.com', 10, 2, null, 'online');
        $online->payment->update(['status' => 'paid']);

        $this->assertStringContainsString('cash on delivery', (new OrderPlacedMail($cash))->render());
        $this->get("/en/order/{$cash->access_token}/invoice")->assertSee('Cash on delivery');

        $email = (new OrderPlacedMail($online->fresh()))->render();
        $this->assertStringContainsString('Paid online', $email);
        $this->assertStringNotContainsString('cash on delivery', $email);
        $this->get("/en/order/{$online->access_token}/invoice")->assertSee('Paid online')->assertDontSee('Cash on delivery');
    }
}
