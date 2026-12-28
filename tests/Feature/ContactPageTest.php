<?php

namespace Tests\Feature;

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
        foreach (['/en/contact' => ['Send a message', 'Contact details'], '/ar/contact' => ['أرسل رسالة', 'بيانات التواصل']] as $url => $titles) {
            foreach (['send-message', 'contact-details'] as $i => $id) {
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

    public function test_contact_details_show_only_what_is_set(): void
    {
        $empty = $this->section('contact-details');
        $this->assertStringContainsString('Contact details coming soon.', $empty);
        $this->assertStringNotContainsString('<a ', $empty);

        Setting::put('shop_whatsapp', '+96550000000');
        Setting::put('shop_email', 'help@sportfit.test');
        $this->assertStringNotContainsString('tel:', $this->section('contact-details'));

        Setting::put('shop_phone', '+965 2200 0000');
        $details = $this->section('contact-details');
        foreach (['href="https://wa.me/96550000000"', '+96550000000</bdi>', 'href="tel:+96522000000"', 'href="mailto:help@sportfit.test"'] as $expected) {
            $this->assertStringContainsString($expected, $details);
        }
        $this->assertStringNotContainsString('coming soon', $details);
    }
}
