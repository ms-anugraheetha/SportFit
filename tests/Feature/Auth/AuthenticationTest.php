<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/en/login');

        $response->assertStatus(200);
    }

    public function test_login_screen_offers_register_reset_and_language_links_in_both_languages(): void
    {
        foreach (['en' => 'Welcome back', 'ar' => 'مرحبًا بعودتك'] as $locale => $heading) {
            $this->get("/{$locale}/login")
                ->assertOk()
                ->assertSee($heading)
                ->assertSee(route('register', ['locale' => $locale]))
                ->assertSee(route('password.request', ['locale' => $locale]))
                ->assertSee('/'.($locale === 'en' ? 'ar' : 'en').'/login')
                ->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false);
        }
    }

    public function test_every_account_page_uses_the_same_layout_and_keeps_its_fields(): void
    {
        $pages = [
            'register' => ['first_name', 'last_name', 'email', 'password', 'password_confirmation'],
            'forgot-password' => ['email'],
            'reset-password/some-token?email=a@example.com' => ['token', 'email', 'password', 'password_confirmation'],
        ];

        foreach (['en', 'ar'] as $locale) {
            foreach ($pages as $path => $fields) {
                $response = $this->get("/{$locale}/{$path}")->assertOk()->assertSee('commercial-gym.webp');
                foreach ($fields as $field) {
                    $response->assertSee('name="'.$field.'"', false);
                }
            }
        }

        $this->get('/en/forgot-password')
            ->assertSee(route('register', ['locale' => 'en']))
            ->assertDontSee('No problem. Just let us know');

        $this->actingAs(User::factory()->unverified()->create());
        $this->get('/en/confirm-password')->assertOk()->assertSee('commercial-gym.webp')->assertSee('name="password"', false);
        $this->get('/en/verify-email')->assertOk()->assertSee('commercial-gym.webp')->assertSee('Resend Verification Email');
    }

    public function test_continue_as_guest_goes_to_the_shop_when_the_cart_is_empty(): void
    {
        $this->get('/en/login')->assertSee('Continue as guest')
            ->assertSee('href="'.route('products.index', ['locale' => 'en']).'" class="btn-outline', false);
    }

    public function test_staff_sent_to_login_from_the_admin_panel_see_no_guest_option(): void
    {
        $this->get('/admin')->assertRedirect();
        $this->get('/en/login')->assertOk()->assertDontSee('Continue as guest');
    }

    public function test_failed_login_shows_the_error_and_keeps_the_email(): void
    {
        $this->from('/en/login')->followingRedirects()
            ->post('/en/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
            ->assertSee(__('auth.failed'))
            ->assertSee('value="nobody@example.com"', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/en/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/en/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/en/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
