<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Mail\NewOrderStaffMail;
use App\Mail\OrderPlacedMail;
use App\Mail\PaymentAttentionMail;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\Payments\FakeGateway;
use Illuminate\Support\Facades\Mail;

class OnlinePaymentTest extends OrderTestCase
{
    private const SECRET = 'test-secret';

    protected function setUp(): void
    {
        parent::setUp();
        config(['sportfit.payments.gateway' => 'fake', 'sportfit.payments.webhook_secret' => self::SECRET]);
        FakeGateway::$statuses = [];
        Setting::put('staff_order_email', 'owner@shop.test');
    }

    private function online(int $stock = 10, int $qty = 2): array
    {
        return $this->placeOrder('buyer@example.com', $stock, $qty, null, 'online');
    }

    private function webhook(array $body, ?string $signature = null)
    {
        $json = json_encode($body);
        $signature ??= hash_hmac('sha256', $json, self::SECRET);

        return $this->call('POST', '/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_SIGNATURE' => $signature,
        ], $json);
    }

    private function paid(Order $order, string $eventId = 'evt-1', ?int $amount = null): array
    {
        return ['event_id' => $eventId, 'reference' => $order->order_number, 'status' => 'paid', 'amount_minor' => $amount ?? $order->total_minor, 'currency' => 'KWD', 'payment_id' => 'pay-1'];
    }

    public function test_online_option_is_off_without_a_gateway(): void
    {
        config(['sportfit.payments.gateway' => null]);
        $variant = $this->variant($this->product('Bar'), ['stock_quantity' => 5, 'sku' => 'OFF-1']);
        $cart = \App\Models\Cart::create(['session_id' => str_repeat('a', 40)]);
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);
        $area = \App\Models\Area::create(['governorate' => 'Hawalli', 'name' => 'X', 'fee_minor' => 0, 'is_active' => true]);

        $this->withCookie(\App\Services\CartService::COOKIE, str_repeat('a', 40))->get('/en/checkout')->assertOk()->assertDontSee('Pay online');

        $this->withCookie(\App\Services\CartService::COOKIE, str_repeat('a', 40))->post('/en/checkout', [
            'idempotency_key' => 'k1', 'full_name' => 'A B', 'email' => 'a@b.com', 'phone' => '55512345', 'area_id' => $area->id,
            'block' => '1', 'street' => '2', 'building' => '3', 'payment_method' => 'online',
        ])->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::count());
    }

    public function test_online_checkout_holds_stock_and_sends_customer_to_the_gateway(): void
    {
        $order = $this->online()[0];

        $this->assertSame(OrderStatus::PendingPayment, $order->order_status);
        $this->assertSame('online', $order->payment->payment_method);
        $this->assertSame($order->order_number, $order->payment->gateway_order_id);
        $this->assertEqualsWithDelta(30, now()->diffInMinutes($order->hold_expires_at, false), 1);
        $this->assertSame(2, $order->items->first()->productVariant->reserved_quantity);
        Mail::assertNothingQueued();   // emails wait for the payment
    }

    public function test_checkout_redirects_to_the_gateway_page(): void
    {
        Mail::fake();
        $variant = $this->variant($this->product('Redirect Bar'), ['stock_quantity' => 5, 'sku' => 'RB-1']);
        $cart = \App\Models\Cart::create(['session_id' => str_repeat('b', 40)]);
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);
        $area = \App\Models\Area::create(['governorate' => 'Hawalli', 'name' => 'Y', 'fee_minor' => 0, 'is_active' => true]);

        $response = $this->withCookie(\App\Services\CartService::COOKIE, str_repeat('b', 40))->post('/en/checkout', [
            'idempotency_key' => 'k2', 'full_name' => 'A B', 'email' => 'a@b.com', 'phone' => '55512345', 'area_id' => $area->id,
            'block' => '1', 'street' => '2', 'building' => '3', 'payment_method' => 'online',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', ['locale' => 'en', 'token' => $order->access_token]).'?fake_gateway=1');
    }

    public function test_paid_webhook_confirms_the_order_once_and_sends_emails_once(): void
    {
        [$order] = $this->online();

        $this->webhook($this->paid($order))->assertOk()->assertJson(['result' => 'paid']);

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->order_status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('paid', $order->payment->status);
        $this->assertNull($order->hold_expires_at);
        Mail::assertQueued(OrderPlacedMail::class, 1);
        Mail::assertQueued(NewOrderStaffMail::class, fn ($m) => $m->hasTo('owner@shop.test'));

        // The gateway retries the same event, and also sends a second event for the same payment.
        $this->webhook($this->paid($order))->assertOk()->assertJson(['result' => 'duplicate']);
        $this->webhook($this->paid($order, 'evt-2'))->assertOk()->assertJson(['result' => 'duplicate']);

        Mail::assertQueued(OrderPlacedMail::class, 1);
        $this->assertSame(2, PaymentTransaction::where('transaction_type', PaymentTransaction::EVENT)->count());
        $this->assertSame(1, $order->statusHistory()->where('status', 'confirmed')->count());
    }

    public function test_bad_signature_and_unknown_reference_change_nothing(): void
    {
        [$order] = $this->online();

        $this->webhook($this->paid($order), 'wrong')->assertStatus(400);
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->order_status);

        $this->webhook(['event_id' => 'e', 'reference' => 'SPF-NOPE', 'status' => 'paid'])->assertOk()->assertJson(['result' => 'unknown']);
    }

    public function test_webhook_is_404_when_no_gateway_is_configured(): void
    {
        config(['sportfit.payments.gateway' => null]);

        $this->webhook(['event_id' => 'e', 'reference' => 'x', 'status' => 'paid'])->assertNotFound();
    }

    public function test_wrong_amount_is_not_confirmed_and_staff_are_told(): void
    {
        [$order] = $this->online();

        $this->webhook($this->paid($order, 'evt-x', 100))->assertJson(['result' => 'mismatch']);

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->order_status);
        $this->assertSame('pending', $order->payment->fresh()->status);
        Mail::assertQueued(PaymentAttentionMail::class, fn ($m) => $m->hasTo('owner@shop.test'));
    }

    public function test_failed_payment_can_be_retried_while_the_hold_runs(): void
    {
        [$order] = $this->online();

        $this->webhook(['event_id' => 'f1', 'reference' => $order->order_number, 'status' => 'failed'])->assertJson(['result' => 'failed']);
        $this->assertSame('failed', $order->payment->fresh()->status);
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->order_status);

        $this->post('/en/order/'.$order->access_token.'/pay')->assertRedirect(route('orders.show', ['locale' => 'en', 'token' => $order->access_token]).'?fake_gateway=1');
        $this->assertSame('pending', $order->payment->fresh()->status);

        $this->webhook($this->paid($order, 'evt-ok'))->assertJson(['result' => 'paid']);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->order_status);
    }

    public function test_unpaid_orders_are_cancelled_and_stock_released_after_the_hold(): void
    {
        [$order, $variant] = $this->online();

        // Still inside the hold: nothing happens.
        $this->assertSame(0, app(PaymentService::class)->expireHolds());
        $this->assertSame(2, $variant->fresh()->reserved_quantity);

        $order->update(['hold_expires_at' => now()->subMinute()]);
        $this->assertSame(1, app(PaymentService::class)->expireHolds());

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->order_status);
        $this->assertSame('expired', $order->payment->fresh()->status);
        $this->assertSame(0, $variant->fresh()->reserved_quantity);
        $this->assertSame(10, $variant->fresh()->stock_quantity);

        // Running it again does nothing more.
        $this->assertSame(0, app(PaymentService::class)->expireHolds());
    }

    public function test_cash_on_delivery_orders_are_never_expired(): void
    {
        [$order] = $this->placeOrder();
        $order->update(['hold_expires_at' => now()->subHour()]);

        $this->assertSame(0, app(PaymentService::class)->expireHolds());
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->order_status);
    }

    public function test_a_payment_the_webhook_missed_is_found_before_cancelling(): void
    {
        [$order] = $this->online();
        $order->update(['hold_expires_at' => now()->subMinute()]);
        FakeGateway::$statuses[$order->order_number] = ['status' => 'paid', 'amount_minor' => $order->total_minor];

        $this->assertSame(0, app(PaymentService::class)->expireHolds());

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->order_status);
        Mail::assertQueued(OrderPlacedMail::class);
    }

    public function test_money_arriving_after_cancellation_goes_to_staff_for_a_decision(): void
    {
        [$order, $variant] = $this->online();
        $order->update(['hold_expires_at' => now()->subMinute()]);
        app(PaymentService::class)->expireHolds();

        $this->webhook($this->paid($order, 'late-1'))->assertJson(['result' => 'paid_late']);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->order_status);
        $this->assertSame('paid', $order->payment->fresh()->status);
        $this->assertSame(0, $variant->fresh()->reserved_quantity);
        Mail::assertQueued(PaymentAttentionMail::class);
    }

    public function test_order_page_asks_the_gateway_when_the_webhook_is_slow(): void
    {
        [$order] = $this->online();
        FakeGateway::$statuses[$order->order_number] = ['status' => 'paid', 'amount_minor' => $order->total_minor];

        $this->get('/en/order/'.$order->access_token)->assertOk()->assertDontSee('Waiting for your payment');

        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->order_status);
    }

    public function test_pending_order_page_shows_the_pay_button(): void
    {
        [$order] = $this->online();

        $this->get('/en/order/'.$order->access_token)->assertOk()->assertSee('Waiting for your payment')->assertSee('Pay now');
    }

    public function test_staff_cannot_push_an_unpaid_online_order_forward(): void
    {
        [$order] = $this->online();
        $staff = $this->staff(Role::OrderStaff);

        $this->actingAs($staff)->post("/admin/orders/{$order->id}/status", ['status' => 'processing'])->assertSessionHas('error');
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->order_status);

        $this->actingAs($staff)->post("/admin/orders/{$order->id}/status", ['status' => 'cancelled'])->assertSessionHas('success');
        $this->assertSame(0, $order->items->first()->productVariant->fresh()->reserved_quantity);
    }

    public function test_scheduled_commands_run(): void
    {
        $this->artisan('payments:expire-holds')->assertExitCode(0);
        $this->artisan('payments:reconcile')->assertExitCode(0);
    }

    public function test_fake_gateway_is_ignored_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->assertFalse(app(\App\Services\Payments\PaymentManager::class)->enabled());
    }

    public function test_a_second_payment_is_reported_to_staff_once(): void
    {
        [$order] = $this->online();
        $this->webhook($this->paid($order))->assertJson(['result' => 'paid']);

        $second = ['payment_id' => 'pay-2'] + $this->paid($order, 'evt-2');
        $this->webhook($second)->assertOk()->assertJson(['result' => 'paid_twice']);
        $this->webhook(['event_id' => 'evt-3'] + $second)->assertOk()->assertJson(['result' => 'duplicate']);

        Mail::assertQueued(PaymentAttentionMail::class, 1);
        Mail::assertQueued(PaymentAttentionMail::class, fn ($m) => $m->reason === 'paid_twice' && str_contains($m->render(), 'paid online twice'));
        $this->assertSame(1, $order->statusHistory()->where('notes', 'like', '%paid a second time%')->count());
        $this->assertSame('pay-1', $order->payment->fresh()->gateway_payment_id);
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->order_status);
    }

    public function test_a_payment_without_amount_or_in_another_currency_is_not_confirmed(): void
    {
        [$order] = $this->online();
        $paid = $this->paid($order);

        foreach ([['amount_minor' => null], ['currency' => null], ['currency' => 'USD']] as $i => $wrong) {
            $this->webhook(['event_id' => "evt-{$i}"] + $wrong + $paid)->assertOk()->assertJson(['result' => 'mismatch']);
        }

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->order_status);
        $this->assertSame('pending', $order->payment->fresh()->status);
        Mail::assertQueued(PaymentAttentionMail::class, 3);
    }

    public function test_a_payment_that_arrives_while_the_order_expires_stays_paid(): void
    {
        [$order] = $this->online();
        $order->update(['hold_expires_at' => now()->subMinute()]);

        // The webhook lands after the order was cancelled but before its payment is marked expired.
        $sent = false;
        \App\Models\OrderStatusHistory::created(function ($row) use ($order, &$sent) {
            if (! $sent && $row->status === 'cancelled') {
                $sent = true;
                $this->webhook($this->paid($order, 'evt-race'))->assertOk();
            }
        });
        app(PaymentService::class)->expireHolds();

        $this->assertTrue($sent);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->order_status);
        $this->assertSame('paid', $order->payment->fresh()->status);
        Mail::assertQueued(PaymentAttentionMail::class, fn ($m) => $m->reason === 'paid_late');
    }

    public function test_the_providers_number_is_saved_for_every_attempt(): void
    {
        [$order] = $this->online();
        $this->post('/en/order/'.$order->access_token.'/pay')->assertRedirect();

        $numbers = $order->payment->sessions()->pluck('gateway_transaction_id');
        $this->assertCount(2, $numbers->unique());
        $this->assertStringStartsWith('fake-session-', $numbers->first());
    }
}
