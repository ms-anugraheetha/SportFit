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
            $this->get('/en'.$page)->assertOk()->assertSee('data-support', false)->assertSee('id="support-panel"', false);
        }
        $this->get('/ar')->assertOk()->assertSee('data-support', false)->assertSee('بيانات التواصل');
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

    private function panel(string $url = '/en'): string
    {
        return Str::between($this->get($url)->assertOk()->getContent(), '<dialog', '</dialog>');
    }

    public function test_panel_has_a_tab_for_the_details_and_one_that_leads_to_the_contact_form(): void
    {
        $panel = $this->panel();

        $this->assertSame(2, substr_count($panel, 'role="tab"'));
        $this->assertStringContainsString('href="'.route('enquiries.create', ['locale' => 'en']).'#send-message"', $panel);
        $this->assertStringNotContainsString('<form', $panel);
        $this->assertStringContainsString('متابعة', $this->panel('/ar'));
    }

    public function test_panel_shows_only_the_details_that_are_set_and_starts_on_the_message_tab_without_any(): void
    {
        $this->get('/en')->assertSee("supportPanel('message')", false);
        $this->assertStringContainsString('Contact details coming soon.', $this->panel());

        Setting::put('shop_whatsapp', '+96550000000');
        Setting::put('shop_email', 'help@sportfit.test');
        $this->get('/en')->assertSee("supportPanel('details')", false);
        $this->assertStringNotContainsString('tel:', $this->panel());

        Setting::put('shop_phone', '+965 2200 0000');
        $panel = $this->panel();
        foreach (['href="tel:+96522000000"', 'href="https://wa.me/96550000000"', 'href="mailto:help@sportfit.test"'] as $link) {
            $this->assertStringContainsString($link, $panel);
        }
        $this->assertStringNotContainsString('coming soon', $panel);
    }

    public function test_contact_page_shows_only_the_details_that_are_set(): void
    {
        $details = fn () => Str::between($this->get('/en/contact')->assertOk()->getContent(), 'id="contact-details"', '</section>');

        $this->assertStringContainsString('Contact details coming soon.', $details());
        $this->assertStringNotContainsString('<a ', $details());

        Setting::put('shop_whatsapp', '+96550000000');
        Setting::put('shop_phone', '+965 2200 0000');
        Setting::put('shop_email', 'help@sportfit.test');
        Setting::put('shop_address', 'Block 1, Shuwaikh');

        foreach (['href="https://wa.me/96550000000"', 'href="tel:+96522000000"', 'href="mailto:help@sportfit.test"', 'Block 1, Shuwaikh'] as $expected) {
            $this->assertStringContainsString($expected, $details());
        }
        $this->assertStringNotContainsString('coming soon', $details());
        $this->get('/ar/contact')->assertOk()->assertSee('بيانات التواصل');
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
