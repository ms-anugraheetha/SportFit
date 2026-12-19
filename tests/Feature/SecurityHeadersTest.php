<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_responses_carry_baseline_security_headers(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy');
    }

    public function test_search_indexing_is_allowed_by_default(): void
    {
        $this->get('/en')->assertOk()->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_staging_asks_search_engines_not_to_index(): void
    {
        config(['sportfit.search_indexing' => false]);

        $this->get('/en')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/admin')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_admin_pages_are_not_cacheable(): void
    {
        $this->get('/admin')->assertRedirect();   // guests are sent to log in
        $this->get('/admin')->assertHeader('Cache-Control');
        $this->assertStringContainsString('no-store', (string) $this->get('/admin')->headers->get('Cache-Control'));
    }

    public function test_hero_button_url_rejects_protocol_relative_links(): void
    {
        $owner = \App\Models\User::factory()->create();
        $owner->forceFill(['role' => \App\Enums\Role::Owner])->save();

        $this->actingAs($owner)->post('/admin/banners', ['button_url' => '//evil.example', 'is_active' => 1])
            ->assertSessionHasErrors('button_url');
    }
}
