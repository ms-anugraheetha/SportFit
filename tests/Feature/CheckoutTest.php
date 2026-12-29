<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Mail\NewOrderStaffMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusChangedMail;
use App\Models\Area;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Admin\AdminTestCase;

class CheckoutTest extends AdminTestCase
{
    private const TOKEN = 'cccccccccccccccccccccccccccccccccccccccc';

    private function area(int $fee = 1500): Area
    {
        return Area::create(['governorate' => 'Hawalli', 'name' => 'Salmiya'.uniqid(), 'fee_minor' => $fee, 'is_active' => true]);
    }

    /** A guest cart (identified by cookie) holding $qty of a fresh variant. */
    private function cartWith(int $stock = 10, int $qty = 2)
    {
        $variant = $this->variant($this->product('Bench'.uniqid()), ['stock_quantity' => $stock, 'sku' => 'C-'.uniqid()]);
        $cart = Cart::create(['session_id' => self::TOKEN]);
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => $qty]);

        return $variant;
    }

    private function payload(Area $area, array $extra = []): array
    {
        return array_merge([
            'idempotency_key' => 'key-'.uniqid(),
            'full_name' => 'Fatima Ali',
            'email' => 'fatima@example.com',
            'phone' => '5551 2345',
            'area_id' => $area->id,
            'block' => '4',
            'street' => 'Street 12',
            'building' => 'House 7',
            'payment_method' => 'cod',
        ], $extra);
    }

    private function place(array $data)
    {
        return $this->withCookie(CartService::COOKIE, self::TOKEN)->post('/en/checkout', $data);
    }

    public function test_empty_cart_redirects_to_cart(): void
    {
        $this->get('/en/checkout')->assertRedirect('/en/cart');
    }

    public function test_login_page_sends_guests_with_a_cart_to_checkout(): void
    {
        $this->cartWith();
        $checkout = route('checkout.create', ['locale' => 'en']);

        $this->withCookie(CartService::COOKIE, self::TOKEN)->get('/en/login')
            ->assertSee('href="'.$checkout.'" class="btn-outline', false);
        $this->withCookie(CartService::COOKIE, self::TOKEN)->get($checkout)->assertOk();
    }

    public function test_guests_choose_how_to_check_out_in_both_languages(): void
    {
        $this->cartWith();
        $this->withCookie(CartService::COOKIE, self::TOKEN);

        foreach (['en' => 'Continue as guest', 'ar' => 'المتابعة كضيف'] as $locale => $guest) {
            $start = route('checkout.start', ['locale' => $locale]);
            $this->get("/{$locale}/cart")->assertSee('href="'.$start.'"', false);
            $this->get($start)->assertOk()
                ->assertSee($guest)
                ->assertSee('href="'.route('checkout.create', ['locale' => $locale]).'"', false)
                ->assertSee('then=login', false)
                ->assertSee('then=register', false);
        }
    }

    public function test_logging_in_from_checkout_returns_there_with_the_cart(): void
    {
        $variant = $this->cartWith();
        $user = User::factory()->create();
        $this->withCookie(CartService::COOKIE, self::TOKEN);

        $this->get('/en/checkout/start?then=login')->assertRedirect('/en/login');
        $this->post('/en/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/en/checkout');
        $this->get('/en/checkout')->assertOk()->assertSee($variant->product->name);
    }

    public function test_registering_from_checkout_returns_there_with_the_cart(): void
    {
        $variant = $this->cartWith();
        $this->withCookie(CartService::COOKIE, self::TOKEN);

        $this->get('/en/checkout/start?then=register')->assertRedirect('/en/register');
        $this->post('/en/register', [
            'first_name' => 'Sara', 'last_name' => 'Ali', 'email' => 'sara@example.com',
            'password' => 'password1', 'password_confirmation' => 'password1',
        ])->assertRedirect('/en/checkout');
        $this->get('/en/checkout')->assertOk()->assertSee($variant->product->name);
    }

    public function test_the_checkout_choice_is_skipped_when_logged_in_or_the_cart_is_empty(): void
    {
        $this->get('/en/checkout/start')->assertRedirect('/en/checkout');

        $user = User::factory()->create();
        $variant = $this->variant($this->product('Rack'), ['stock_quantity' => 5, 'sku' => 'RACK-1']);
        Cart::create(['user_id' => $user->id])->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        $this->actingAs($user)->get('/en/checkout/start')->assertRedirect('/en/checkout');
        $this->actingAs($user)->get('/en/cart')->assertDontSee('/en/checkout/start');
    }

    public function test_guest_checkout_creates_order_reserves_stock_and_clears_cart(): void
    {
        Mail::fake();
        $variant = $this->cartWith(10, 2);
        $area = $this->area(1500);

        $response = $this->place($this->payload($area));

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', ['locale' => 'en', 'token' => $order->access_token]));
        $this->assertSame(OrderStatus::Confirmed, $order->order_status);
        $this->assertSame(1500, $order->shipping_fee_minor);
        $this->assertSame($order->subtotal_minor + 1500, $order->total_minor);
        $this->assertSame('fatima@example.com', $order->email);
        $this->assertNull($order->user_id);
        $this->assertSame(1, $order->items()->count());

        $variant->refresh();
        $this->assertSame(2, $variant->reserved_quantity);
        $this->assertSame(10, $variant->stock_quantity);   // on-hand not touched until shipped
        $this->assertSame(8, $variant->available_quantity);
        $this->assertSame(0, Cart::first()->items()->count());
    }

    public function test_double_submit_with_same_key_gives_one_order_and_one_reservation(): void
    {
        Mail::fake();
        $variant = $this->cartWith(10, 2);
        $data = $this->payload($this->area());

        $this->place($data);
        // Customer refreshes / double-clicks: same key, even if the cart were refilled.
        $cart = Cart::first();
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);
        $this->place($data);

        $this->assertSame(1, Order::count());
        $this->assertSame(2, $variant->fresh()->reserved_quantity);
    }

    public function test_oversell_is_refused(): void
    {
        Mail::fake();
        $variant = $this->cartWith(5, 3);
        $variant->forceFill(['reserved_quantity' => 4])->save();   // only 1 left

        $this->place($this->payload($this->area()))->assertRedirect('/en/cart')->assertSessionHas('error');

        $this->assertSame(0, Order::count());
        $this->assertSame(4, $variant->fresh()->reserved_quantity);
    }

    public function test_validation_rejects_bad_phone_and_inactive_area(): void
    {
        $this->cartWith();
        $area = $this->area();

        $this->place($this->payload($area, ['phone' => '123']))->assertSessionHasErrors('phone');

        $area->update(['is_active' => false]);
        $this->place($this->payload($area))->assertSessionHasErrors();
        $this->assertSame(0, Order::count());
    }

    public function test_area_is_a_search_box_with_only_active_areas_and_inline_messages(): void
    {
        $this->cartWith();
        $active = $this->area();
        $hidden = Area::create(['governorate' => 'Hawalli', 'name' => 'Closed Area', 'fee_minor' => 0, 'is_active' => false]);

        $html = $this->withCookie(CartService::COOKIE, self::TOKEN)->get('/en/checkout')->assertOk()
            ->assertSee('role="combobox"', false)
            ->assertSee('name="area_id"', false)
            ->assertSee('novalidate', false)
            ->assertSee('Enter an 8-digit Kuwait number starting with 2, 5, 6 or 9.')
            ->getContent();

        $this->assertStringNotContainsString('<select', $html, 'no full drop-down list of areas');
        $this->assertStringContainsString($active->name, $html);
        $this->assertStringNotContainsString('Closed Area', $html);
    }

    public function test_logged_in_user_order_is_linked_and_listed(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $variant = $this->variant($this->product('Mat'), ['stock_quantity' => 5, 'sku' => 'M-1']);
        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        $this->actingAs($user)->post('/en/checkout', $this->payload($this->area()));

        $order = Order::firstOrFail();
        $this->assertSame($user->id, $order->user_id);
        $this->actingAs($user)->get('/en/account/orders')->assertOk()->assertSee($order->order_number);
    }

    public function test_emails_are_queued_to_customer_and_staff(): void
    {
        Mail::fake();
        $this->staff(Role::Owner)->forceFill(['email' => 'owner@shop.test'])->save();
        $this->cartWith();

        $this->place($this->payload($this->area()));

        Mail::assertQueued(OrderPlacedMail::class, fn ($m) => $m->hasTo('fatima@example.com'));
        Mail::assertQueued(NewOrderStaffMail::class, fn ($m) => $m->hasTo('owner@shop.test'));
    }

    public function test_staff_email_setting_overrides_owner_email(): void
    {
        Mail::fake();
        $this->staff(Role::Owner)->forceFill(['email' => 'owner@shop.test'])->save();
        Setting::put('staff_order_email', 'orders@shop.test');
        $this->cartWith();

        $this->place($this->payload($this->area()));

        Mail::assertQueued(NewOrderStaffMail::class, fn ($m) => $m->hasTo('orders@shop.test'));
    }

    private function placedOrder(int $stock = 10, int $qty = 2): array
    {
        Mail::fake();
        $variant = $this->cartWith($stock, $qty);
        $this->place($this->payload($this->area()));

        return [Order::firstOrFail(), $variant];
    }

    public function test_cancel_before_shipping_releases_reservation(): void
    {
        [$order, $variant] = $this->placedOrder();

        app(OrderService::class)->changeStatus($order, OrderStatus::Cancelled);

        $this->assertSame(0, $variant->fresh()->reserved_quantity);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->order_status);
    }

    public function test_shipping_deducts_stock_once(): void
    {
        [$order, $variant] = $this->placedOrder();
        $service = app(OrderService::class);

        $service->changeStatus($order, OrderStatus::Processing);
        $service->changeStatus($order->fresh(), OrderStatus::Shipped);
        $service->changeStatus($order->fresh(), OrderStatus::Shipped);   // repeat is harmless
        $service->changeStatus($order->fresh(), OrderStatus::Delivered);

        $variant->refresh();
        $this->assertSame(8, $variant->stock_quantity);
        $this->assertSame(0, $variant->reserved_quantity);
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->order_status);
    }

    public function test_status_rules(): void
    {
        $this->assertTrue(OrderStatus::Confirmed->canMoveTo(OrderStatus::Processing));
        $this->assertTrue(OrderStatus::Processing->canMoveTo(OrderStatus::Cancelled));
        $this->assertFalse(OrderStatus::Shipped->canMoveTo(OrderStatus::Cancelled));
        $this->assertFalse(OrderStatus::Delivered->canMoveTo(OrderStatus::Processing));
        $this->assertFalse(OrderStatus::Cancelled->canMoveTo(OrderStatus::Confirmed));
    }

    public function test_status_change_queues_email_and_writes_history(): void
    {
        [$order] = $this->placedOrder();

        app(OrderService::class)->changeStatus($order, OrderStatus::Processing);

        Mail::assertQueued(OrderStatusChangedMail::class, fn ($m) => $m->hasTo('fatima@example.com'));
        $this->assertSame(2, $order->statusHistory()->count());   // placed + processing
    }

    public function test_tracking_lookup_by_number_and_email(): void
    {
        [$order] = $this->placedOrder();

        $this->post('/en/track-order', ['order_number' => $order->order_number, 'email' => 'FATIMA@example.com'])
            ->assertRedirect(route('orders.show', ['locale' => 'en', 'token' => $order->access_token]));

        $this->post('/en/track-order', ['order_number' => $order->order_number, 'email' => 'other@example.com'])
            ->assertSessionHasErrors('order_number');
    }

    public function test_order_page_needs_the_private_token(): void
    {
        [$order] = $this->placedOrder();

        $this->get('/en/order/'.$order->access_token)->assertOk()->assertSee($order->order_number);
        $this->get('/en/order/'.str_repeat('z', 40))->assertNotFound();
    }

    public function test_only_owner_manages_areas(): void
    {
        $area = $this->area();
        $owner = $this->staff(Role::Owner);
        $staff = $this->staff(Role::OrderStaff);

        $this->actingAs($staff)->get('/admin/areas')->assertForbidden();
        $this->actingAs($owner)->get('/admin/areas')->assertOk();

        $this->actingAs($owner)->put('/admin/areas/'.$area->id, ['fee' => '2.500', 'is_active' => '1'])->assertSessionHas('success');
        $this->assertSame(2500, $area->fresh()->fee_minor);

        $this->actingAs($owner)->post('/admin/areas/bulk', ['governorate' => 'Hawalli', 'fee' => '3'])->assertSessionHas('success');
        $this->assertSame(3000, $area->fresh()->fee_minor);
    }

    public function test_a_deleted_item_cannot_be_ordered(): void
    {
        $area = $this->area();
        $variant = $this->cartWith();
        $variant->delete();

        $this->place($this->payload($area))->assertRedirect('/en/cart')->assertSessionHas('error');
        $this->assertSame(0, Order::count());
    }

    public function test_one_item_on_two_cart_lines_cannot_oversell(): void
    {
        $variant = $this->cartWith(1, 1);
        Cart::firstOrFail()->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        $this->place($this->payload($this->area()))->assertRedirect('/en/cart')->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(0, $variant->fresh()->reserved_quantity);
    }

    public function test_a_changed_total_is_shown_before_the_order_is_placed(): void
    {
        Mail::fake();
        $area = $this->area(1500);
        $variant = $this->cartWith(10, 2);
        $seen = 2 * $variant->price_minor + 1500;
        $variant->update(['price_minor' => $variant->price_minor + 5000]);

        $this->place($this->payload($area, ['seen_total' => $seen]))->assertRedirect('/en/checkout')->assertSessionHas('error');
        $this->assertSame(0, Order::count());
        $this->assertSame(0, $variant->fresh()->reserved_quantity);
        $this->withCookie(CartService::COOKIE, self::TOKEN)->get('/en/checkout')->assertOk()
            ->assertSee('The total of your order has changed.')->assertSee('Fatima Ali');   // what they typed is kept

        $this->place($this->payload($area, ['seen_total' => $seen + 10000]))->assertSessionHas('success');
        $this->assertSame($seen + 10000, Order::firstOrFail()->total_minor);
    }
}
