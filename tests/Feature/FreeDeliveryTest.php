<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Area;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\CartService;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Admin\AdminTestCase;

class FreeDeliveryTest extends AdminTestCase
{
    private const TOKEN = 'dddddddddddddddddddddddddddddddddddddddd';

    private Area $area;

    /** A guest cart worth KWD 25.000 and an area that costs KWD 1.500. */
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->area = Area::create(['governorate' => 'Hawalli', 'name' => 'Salmiya', 'fee_minor' => 1500, 'is_active' => true]);
        $variant = $this->variant($this->product('Bench'), ['sku' => 'FD-1']);
        Cart::create(['session_id' => self::TOKEN])->items()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);
        $this->withCookie(CartService::COOKIE, self::TOKEN);
    }

    private function place(): Order
    {
        $this->post('/en/checkout', [
            'idempotency_key' => 'free-1', 'full_name' => 'Fatima Ali', 'email' => 'fatima@example.com', 'phone' => '55512345',
            'area_id' => $this->area->id, 'block' => '4', 'street' => 'Street 12', 'building' => 'House 7', 'payment_method' => 'cod',
        ])->assertSessionHasNoErrors();

        return Order::firstOrFail();
    }

    public function test_no_amount_means_the_area_fee_always_applies(): void
    {
        $this->get('/en/cart')->assertDontSee('free delivery')->assertSee('Delivery fees are added at checkout.');
        $this->assertSame(1500, $this->place()->shipping_fee_minor);
    }

    public function test_reaching_the_amount_exactly_makes_delivery_free(): void
    {
        Setting::put('free_delivery_from_minor', '25000');

        $this->get('/en/cart')->assertSee('Your order has free delivery.')->assertDontSee('Delivery fees are added at checkout.');
        $this->get('/ar/cart')->assertSee('طلبك مؤهل للتوصيل المجاني.');
        $this->get('/en/checkout')->assertOk()->assertSee('\u0022feeText\u0022:\u0022Free\u0022', false);

        $order = $this->place();
        $this->assertSame(0, $order->shipping_fee_minor);
        $this->assertSame(25000, $order->total_minor);
        $this->assertSame(25000, Payment::where('order_id', $order->id)->value('amount_minor'));
    }

    public function test_one_fils_below_the_amount_still_pays_the_area_fee(): void
    {
        Setting::put('free_delivery_from_minor', '25001');

        $this->get('/en/cart')->assertSee('Add KWD 0.001 more for free delivery.');
        $order = $this->place();
        $this->assertSame(1500, $order->shipping_fee_minor);
        $this->assertSame(26500, $order->total_minor);
    }

    public function test_owner_sets_changes_and_clears_the_amount(): void
    {
        $owner = $this->staff(Role::Owner);
        $save = fn (string $amount) => $this->actingAs($owner)->put('/admin/settings', ['max_product_images' => 8, 'free_delivery_from' => $amount]);

        $save('50.5')->assertSessionHasNoErrors();
        $this->assertSame(50500, Setting::freeDeliveryFrom());
        $this->get('/admin/settings')->assertSee('value="50.500"', false);

        foreach (['0', '-5', 'abc', '1.2345'] as $bad) {
            $save($bad)->assertSessionHasErrors(['free_delivery_from' => 'Enter an amount in KWD above 0, with up to 3 decimals, or leave it empty to turn free delivery off.']);
        }
        $this->assertSame(50500, Setting::freeDeliveryFrom());

        $save('')->assertSessionHasNoErrors();
        $this->assertNull(Setting::freeDeliveryFrom());
    }

    public function test_only_the_owner_can_change_it(): void
    {
        $this->actingAs($this->staff(Role::OrderStaff))->put('/admin/settings', ['max_product_images' => 8, 'free_delivery_from' => '1'])->assertForbidden();
    }
}
