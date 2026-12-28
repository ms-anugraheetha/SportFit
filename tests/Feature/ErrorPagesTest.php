<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);
    }

    /** A page under /{locale}/test-error that fails the way $fail does. */
    private function failingPage(callable $fail): void
    {
        Route::middleware('web')->any('/{locale}/test-error', $fail)->where('locale', 'en|ar');
        Route::middleware('web')->any('/admin/test-error', $fail);
    }

    public function test_wrong_address_shows_the_shop_page_in_the_language_of_the_address(): void
    {
        $this->get('/en/nothing-here')->assertNotFound()
            ->assertSee('Page not found')->assertSee('id="site-header"', false)->assertSee(url('/en/products'), false);

        $this->get('/ar/nothing-here')->assertNotFound()
            ->assertSee('dir="rtl"', false)->assertSee('الصفحة غير موجودة')->assertSee(url('/ar/products'), false);

        $this->get('/nothing-here')->assertNotFound()->assertSee('lang="en"', false);
    }

    public function test_missing_product_is_not_found_in_arabic(): void
    {
        $this->get('/ar/products/gone')->assertNotFound()->assertSee('الصفحة غير موجودة');
    }

    public function test_logged_in_customer_stays_logged_in_on_the_not_found_page(): void
    {
        $user = User::factory()->create(['first_name' => 'Fatima', 'last_name' => 'Test']);

        $this->actingAs($user)->get('/en/nothing-here')->assertNotFound()->assertSee('Fatima Test');
    }

    public function test_admin_errors_are_english_and_lead_back_to_the_dashboard(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['role' => Role::Owner])->save();

        $this->actingAs($owner)->get('/admin/orders/999999')->assertNotFound()
            ->assertSee('lang="en"', false)->assertSee('Back to the dashboard')->assertDontSee('id="site-header"', false);
    }

    public function test_customer_without_access_sees_the_no_access_page(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden()
            ->assertSee('You don&#039;t have access to this page.', false);
    }

    public function test_crash_page_needs_no_database_and_hides_the_details(): void
    {
        $this->failingPage(function () {
            config(['database.default' => 'broken']);   // from here on any query fails

            throw new \RuntimeException('secret detail');
        });

        $this->get('/ar/test-error')->assertStatus(500)
            ->assertSee('حدث خطأ من جانبنا')->assertSee('dir="rtl"', false)->assertDontSee('secret detail');

        config(['database.default' => 'sqlite']);
    }

    public function test_other_errors_have_their_own_page(): void
    {
        foreach ([429 => 'Too many attempts.', 503 => 'quick update', 413 => 'Please go back and try again.', 502 => 'on our side'] as $status => $text) {
            $this->failingPage(fn () => abort($status));
            $this->get('/en/test-error')->assertStatus($status)->assertSee($text);
        }
    }

    public function test_background_requests_still_get_json(): void
    {
        $this->getJson('/en/nothing-here')->assertNotFound()->assertHeader('Content-Type', 'application/json');
        $this->failingPage(fn () => throw new TokenMismatchException);
        $this->postJson('/en/test-error')->assertStatus(419)->assertHeader('Content-Type', 'application/json');
    }

    public function test_expired_form_returns_with_its_details_but_never_passwords(): void
    {
        // The CSRF check is skipped while testing, so switch it on.
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        $this->from(url('/ar/contact'))->post('/ar/contact', ['name' => 'Fatima', 'password' => 'hunter22'])
            ->assertRedirect('/ar/contact');
        $this->assertSame('Fatima', session()->getOldInput('name'));
        $this->assertNull(session()->getOldInput('password'));

        $this->get('/ar/contact')->assertSee('بقيت هذه الصفحة مفتوحة', false)->assertSee('Fatima');
        $this->get('/ar/contact')->assertDontSee('بقيت هذه الصفحة مفتوحة', false);
    }

    public function test_expired_form_never_redirects_to_another_site(): void
    {
        $this->failingPage(fn () => throw new TokenMismatchException);

        foreach (['https://evil.example/form', url('/').'.evil.example/form', ''] as $referer) {
            $this->post('/en/test-error', ['name' => 'x'], ['referer' => $referer])
                ->assertRedirect('/en')->assertSessionMissing('form_expired');
        }
        $this->post('/admin/test-error', [], ['referer' => 'https://evil.example'])->assertRedirect('/admin');
    }

    public function test_expired_login_and_admin_forms_show_the_message(): void
    {
        $this->withSession(['form_expired' => true])->get('/en/login')->assertOk()->assertSee('open for too long');

        $owner = User::factory()->create();
        $owner->forceFill(['role' => Role::Owner])->save();
        $this->actingAs($owner)->withSession(['form_expired' => true])->get('/admin/settings')->assertOk()->assertSee('open for too long');
    }
}
