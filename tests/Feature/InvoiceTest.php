<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Setting;

class InvoiceTest extends OrderTestCase
{
    public function test_customer_opens_the_invoice_through_the_private_link(): void
    {
        [$order] = $this->placeOrder();
        Setting::put('shop_name', 'SportFit Kuwait Co.');
        Setting::put('shop_phone', '+965 1234 5678');

        $this->get('/en/order/'.$order->access_token.'/invoice')
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('SportFit Kuwait Co.')
            ->assertSee('+965 1234 5678')
            ->assertSee('Block 4, Street 12, House 7')
            ->assertSee(\App\Support\Money::format($order->total_minor));

        $this->get('/en/order/'.str_repeat('z', 40).'/invoice')->assertNotFound();
    }

    public function test_staff_open_the_invoice_from_admin_and_others_cannot(): void
    {
        [$order] = $this->placeOrder();

        $this->get('/admin/orders/'.$order->id.'/invoice')->assertRedirect('/en/login');
        $this->actingAs($this->staff(Role::ProductManager))->get('/admin/orders/'.$order->id.'/invoice')->assertForbidden();
        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin/orders/'.$order->id.'/invoice')->assertOk()->assertSee('INVOICE');
    }

    public function test_owner_saves_shop_details(): void
    {
        $this->actingAs($this->staff(Role::Owner))->put('/admin/settings', [
            'max_product_images' => 8, 'shop_name' => 'SportFit Co', 'shop_address' => "Salmiya\nKuwait", 'shop_phone' => '123', 'shop_email' => 'hi@sportfit.test',
        ])->assertSessionHas('success');

        $this->assertSame('SportFit Co', Setting::shop()['name']);
        $this->assertSame('hi@sportfit.test', Setting::shop()['email']);
    }
}
