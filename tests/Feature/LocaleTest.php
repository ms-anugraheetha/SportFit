<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_english_by_default(): void
    {
        $this->get('/')->assertRedirect('/en');
    }

    public function test_english_pages_are_left_to_right(): void
    {
        $this->get('/en/products')
            ->assertOk()
            ->assertSee('lang="en"', false)
            ->assertSee('dir="ltr"', false);
    }

    public function test_arabic_pages_are_right_to_left_and_translated(): void
    {
        $this->get('/ar/products')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('جميع المنتجات');
    }

    public function test_unknown_language_is_not_found(): void
    {
        $this->get('/fr/products')->assertNotFound();
    }

    public function test_language_switch_keeps_the_page_and_query_string(): void
    {
        $this->get('/en/products?sort=name_asc')
            ->assertOk()
            ->assertSee('href="'.url('/ar/products').'?sort=name_asc"', false);
    }

    public function test_phone_header_names_the_other_language_without_a_globe(): void
    {
        foreach (['/en/products' => 'العربية', '/ar/products' => 'English'] as $page => $name) {
            $html = $this->get($page)->assertOk()->getContent();
            $this->assertSame(1, preg_match('~<span class="md:hidden">\s*(<a .*?</a>)~s', $html, $match));
            $this->assertSame($name, trim(strip_tags($match[1])));
            $this->assertStringNotContainsString('<svg', $match[1]);
        }
    }

    public function test_header_language_buttons_turn_red_on_hover_like_the_other_header_buttons(): void
    {
        foreach (['/en/products', '/ar/products'] as $page) {
            $html = $this->get($page)->assertOk()->getContent();
            $header = substr($html, strpos($html, '<header'), strpos($html, '</header>') - strpos($html, '<header'));

            // One button for phones, one for larger screens.
            $this->assertSame(2, preg_match_all('~<a [^>]*hreflang="[^>]*class="[^"]*hover:text-brand[^"]*"~s', $header));
        }
    }

    public function test_root_remembers_the_last_language_used(): void
    {
        $this->get('/ar/products');

        $this->get('/')->assertRedirect('/ar');
    }

    public function test_guest_is_sent_to_the_login_page_in_the_same_language(): void
    {
        $this->get('/ar/dashboard')->assertRedirect('/ar/login');
    }
}
