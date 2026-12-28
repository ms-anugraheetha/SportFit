<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Setting;
use Illuminate\Support\Str;
use Tests\Feature\Admin\AdminTestCase;

class ContactPageTest extends AdminTestCase
{
    /** The <details> tag and content of one section of the page. */
    private function section(string $id, string $url = '/en/contact'): string
    {
        return Str::between($this->get($url)->assertOk()->getContent(), '<details id="'.$id.'"', '</details>');
    }

    private function isOpen(string $section): bool
    {
        return str_contains(Str::before($section, '>'), ' open');
    }

    public function test_sections_start_closed_in_both_languages(): void
    {
        foreach (['/en/contact' => ['Send a message', 'Call us', 'Find us'], '/ar/contact' => ['أرسل رسالة', 'اتصل بنا', 'موقعنا']] as $url => $titles) {
            foreach (['send-message', 'call-us', 'find-us'] as $i => $id) {
                $section = $this->section($id, $url);
                $this->assertFalse($this->isOpen($section), "$url $id");
                $this->assertStringContainsString($titles[$i], $section);
            }
        }
    }

    public function test_form_is_open_for_callbacks_and_after_a_mistake_and_closed_once_sent(): void
    {
        $this->assertTrue($this->isOpen($this->section('send-message', '/en/contact?type=callback')));

        $this->from('/en/contact')->post('/en/contact', ['type' => 'general', 'name' => 'Omar', 'phone' => 'abc', 'message' => 'Hello'])->assertRedirect('/en/contact');
        $form = $this->section('send-message');
        $this->assertTrue($this->isOpen($form));
        $this->assertStringContainsString('aria-invalid="true"', $form);
        $this->assertStringContainsString('value="Omar"', $form);

        $this->post('/en/contact', ['type' => 'general', 'name' => 'Omar', 'phone' => '5551 2345', 'message' => 'Hello'])->assertSessionHas('success');
        $page = $this->get('/en/contact')->assertSee('Thank you! We will get back to you soon.')->getContent();
        $this->assertFalse($this->isOpen(Str::between($page, '<details id="send-message"', '</details>')));
    }

    public function test_sections_show_only_the_details_that_are_set(): void
    {
        foreach (['call-us', 'find-us'] as $id) {
            $this->assertStringContainsString('Contact details coming soon.', $this->section($id));
            $this->assertStringNotContainsString('<a ', $this->section($id));
        }

        Setting::put('shop_whatsapp', '+96550000000');
        Setting::put('shop_phone', '+965 2200 0000');
        Setting::put('shop_email', 'help@sportfit.test');
        Setting::put('shop_address', 'Block 1, Shuwaikh');

        $call = $this->section('call-us');
        $find = $this->section('find-us');
        foreach (['href="https://wa.me/96550000000"', 'href="tel:+96522000000"'] as $expected) {
            $this->assertStringContainsString($expected, $call);
        }
        foreach (['Block 1, Shuwaikh', 'query=Block%201%2C%20Shuwaikh"', 'href="tel:+96522000000"', 'href="mailto:help@sportfit.test"'] as $expected) {
            $this->assertStringContainsString($expected, $find);
        }
        $this->assertStringNotContainsString('coming soon', $call.$find);
        $this->assertStringNotContainsString('Opening hours', $find);
    }

    public function test_owner_sets_opening_hours_and_arabic_falls_back_to_english(): void
    {
        $save = fn (array $hours) => $this->actingAs($this->staff(Role::Owner))
            ->put('/admin/settings', ['max_product_images' => 8, 'shop_phone' => '2200 0000'] + $hours)->assertSessionHasNoErrors();

        $save(['shop_hours' => 'Saturday to Thursday: 9:00 to 21:00']);
        foreach (['/en/contact', '/ar/contact'] as $url) {
            $this->assertStringContainsString('Saturday to Thursday', $this->section('call-us', $url));
            $this->assertStringContainsString('Saturday to Thursday', $this->section('find-us', $url));
        }

        $save(['shop_hours' => 'Saturday to Thursday: 9:00 to 21:00', 'shop_hours_ar' => 'السبت إلى الخميس']);
        $this->assertStringContainsString('السبت إلى الخميس', $this->section('call-us', '/ar/contact'));
        $this->assertStringContainsString('Saturday to Thursday', $this->section('call-us'));
        $this->get('/admin/settings')->assertSee('السبت إلى الخميس');
    }
}
