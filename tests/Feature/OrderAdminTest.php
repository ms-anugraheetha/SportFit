<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Mail\OrderStatusChangedMail;
use Illuminate\Support\Facades\Mail;

class OrderAdminTest extends OrderTestCase
{
    public function test_order_staff_see_orders_but_product_managers_do_not(): void
    {
        [$order] = $this->placeOrder();

        $this->actingAs($this->staff(Role::ProductManager))->get('/admin/orders')->assertForbidden();
        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin/orders')->assertOk()->assertSee($order->order_number);
        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin/orders/'.$order->id)->assertOk()->assertSee('Update status');
    }

    public function test_orders_can_be_searched_and_filtered(): void
    {
        [$order] = $this->placeOrder('alice@example.com');
        $this->placeOrder('bob@example.com');
        $staff = $this->staff(Role::OrderStaff);

        $this->actingAs($staff)->get('/admin/orders?q=alice@example.com')->assertSee($order->order_number)->assertDontSee('bob@example.com');
        $this->actingAs($staff)->get('/admin/orders?status=shipped')->assertSee('No orders found');
    }

    public function test_staff_move_an_order_forward_and_stock_is_deducted_on_shipping(): void
    {
        [$order, $variant] = $this->placeOrder();
        $staff = $this->staff(Role::OrderStaff);
        Mail::fake();

        $this->actingAs($staff)->post("/admin/orders/{$order->id}/status", ['status' => 'processing'])->assertSessionHas('success');
        $this->actingAs($staff)->post("/admin/orders/{$order->id}/status", ['status' => 'shipped', 'tracking_number' => 'TRK-99', 'notes' => 'Courier picked up'])->assertSessionHas('success');

        $order->refresh();
        $variant->refresh();
        $this->assertSame(OrderStatus::Shipped, $order->order_status);
        $this->assertSame('TRK-99', $order->tracking_number);
        $this->assertSame(8, $variant->stock_quantity);
        $this->assertSame(0, $variant->reserved_quantity);
        $this->assertSame($staff->id, $order->statusHistory()->reorder()->latest('id')->first()->changed_by);
        Mail::assertQueued(OrderStatusChangedMail::class, 2);
    }

    public function test_invalid_status_moves_are_refused(): void
    {
        [$order] = $this->placeOrder();
        $staff = $this->staff(Role::OrderStaff);

        $this->actingAs($staff)->post("/admin/orders/{$order->id}/status", ['status' => 'delivered'])->assertSessionHas('success');
        $this->actingAs($staff)->post("/admin/orders/{$order->id}/status", ['status' => 'processing'])->assertSessionHas('error');
        $this->actingAs($staff)->post("/admin/orders/{$order->id}/status", ['status' => 'nonsense'])->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->order_status);
    }

    public function test_cancelling_releases_stock(): void
    {
        [$order, $variant] = $this->placeOrder();

        $this->actingAs($this->staff(Role::OrderStaff))->post("/admin/orders/{$order->id}/status", ['status' => 'cancelled']);

        $this->assertSame(0, $variant->fresh()->reserved_quantity);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
    }

    public function test_cash_received_only_after_delivery_and_only_once(): void
    {
        [$order] = $this->placeOrder();
        $staff = $this->staff(Role::OrderStaff);

        $this->actingAs($staff)->post("/admin/orders/{$order->id}/cash")->assertSessionHas('error');
        $this->assertSame('pending', $order->payment->fresh()->status);

        $this->actingAs($staff)->post("/admin/orders/{$order->id}/status", ['status' => 'delivered']);
        $this->actingAs($staff)->post("/admin/orders/{$order->id}/cash")->assertSessionHas('success');
        $paidAt = $order->payment->fresh()->paid_at;
        $this->assertSame('paid', $order->payment->fresh()->status);

        $this->actingAs($staff)->post("/admin/orders/{$order->id}/cash");
        $this->assertTrue($paidAt->equalTo($order->payment->fresh()->paid_at));
    }

    public function test_customer_list_is_for_owner_and_order_staff(): void
    {
        $customer = \App\Models\User::factory()->create();

        $this->actingAs($this->staff(Role::ProductManager))->get('/admin/customers')->assertForbidden();
        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin/customers')->assertOk()->assertSee($customer->email);
        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin/customers/'.$customer->id)->assertOk();
        // Staff accounts are not customers.
        $this->actingAs($this->staff(Role::Owner))->get('/admin/customers/'.$this->staff(Role::OrderStaff)->id)->assertNotFound();
    }

    public function test_dashboard_shows_order_counts_to_order_staff(): void
    {
        $this->placeOrder();

        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin')->assertOk()->assertSee('New orders to process');
    }
}
