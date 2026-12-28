<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Setting;
use App\Services\CartService;
use Illuminate\Support\Str;
use Tests\Feature\Admin\AdminTestCase;

class SupportButtonTest extends AdminTestCase
{
    public function test_button_shows_on_shop_pages_in_both_languages(): void
    {
        $product = $this->product();
        $this->variant($product);

        foreach (['', '/products', '/products/'.$product->slug, '/cart', '/contact'] as $page) {
            $this->get('/en'.$page)->assertOk()->assertSee('data-support', false)->assertSee('How can we help?');
        }
        $this->get('/ar')->assertOk()->assertSee('data-support', false)->assertSee('كيف يمكننا مساعدتك؟');
    }

    public function test_button_is_hidden_on_both_checkout_pages(): void
    {
        $token = str_repeat('s', 40);
        $variant = $this->variant($this->product());
        $this->withCookie(CartService::COOKIE, $token)
            ->post('/en/cart', ['product_variant_id' => $variant->id, 'quantity' => 1]);

        foreach (['/en/checkout/start', '/en/checkout'] as $page) {
            $this->withCookie(CartService::COOKIE, $token)->get($page)->assertOk()->assertDontSee('data-support', false);
        }
    }

    public function test_whatsapp_and_call_show_only_when_their_numbers_are_set(): void
    {
        $this->get('/en')->assertSee('Send a message')->assertDontSee('wa.me', false)->assertDontSee('href="tel:', false);

        Setting::put('shop_whatsapp', '+96550000000');
        Setting::put('shop_phone', '+965 2200 0000');

        $this->get('/en')->assertSee('href="https://wa.me/96550000000"', false)->assertSee('href="tel:+96522000000"', false);
    }

    public function test_menu_shows_the_contact_details_that_are_set_and_links_to_the_contact_form(): void
    {
        $menu = fn () => Str::between($this->get('/en')->getContent(), 'id="support-menu"', 'aria-controls="support-menu"');

        $this->assertStringNotContainsString('mailto:', $menu());
        $this->assertStringNotContainsString('Address', $menu());

        Setting::put('shop_email', 'help@sportfit.test');
        Setting::put('shop_address', 'Block 1, Shuwaikh');

        $this->assertStringContainsString('href="mailto:help@sportfit.test"', $menu());
        $this->assertStringContainsString('Block 1, Shuwaikh', $menu());
        $this->assertStringContainsString('href="'.route('enquiries.create', ['locale' => 'en']).'"', $menu());
        $this->assertStringNotContainsString('<form', $menu());
    }

    public function test_numbers_are_turned_into_working_links(): void
    {
        foreach (['50000000' => '96550000000', '0096550000000' => '96550000000', '+447700900123' => '447700900123'] as $typed => $expected) {
            Setting::put('shop_whatsapp', (string) $typed);
            $this->assertSame('https://wa.me/'.$expected, Setting::whatsappUrl());
        }

        Setting::put('shop_phone', '2200 0000 / 2211 1111');
        $this->assertSame('tel:22000000', Setting::telUrl());
        Setting::put('shop_phone', 'To be confirmed');
        $this->assertNull(Setting::telUrl());
    }

    public function test_owner_sets_the_whatsapp_number_and_bad_numbers_are_refused(): void
    {
        $owner = $this->staff(Role::Owner);

        $this->actingAs($owner)->put('/admin/settings', ['max_product_images' => 8, 'shop_whatsapp' => '+965 5000-0000'])->assertSessionHasNoErrors();
        $this->assertSame('+96550000000', Setting::get('shop_whatsapp'));
        $this->actingAs($owner)->get('/admin/settings')->assertOk()->assertSee('+96550000000');

        $this->actingAs($owner)->put('/admin/settings', ['max_product_images' => 8, 'shop_whatsapp' => 'call me'])->assertSessionHasErrors('shop_whatsapp');
        $this->assertSame('+96550000000', Setting::get('shop_whatsapp'));

        $this->actingAs($owner)->put('/admin/settings', ['max_product_images' => 8, 'shop_whatsapp' => ''])->assertSessionHasNoErrors();
        $this->assertNull(Setting::whatsappUrl());
    }
}
