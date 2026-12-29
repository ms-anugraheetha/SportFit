<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginLimitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sportfit.login_limits' => [
            'pair' => ['attempts' => 3, 'minutes' => 1],
            'connection' => ['attempts' => 6, 'minutes' => 15],
            'account' => ['attempts' => 5, 'minutes' => 15],
        ]]);
    }

    private function login(string $email, string $password = 'wrong', string $ip = '10.0.0.1'): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/en/login', compact('email', 'password'));
    }

    private function assertRefused(TestResponse $response): void
    {
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    private function assertWrongPassword(TestResponse $response): void
    {
        $response->assertSessionHasErrors(['email' => trans('auth.failed')]);
    }

    public function test_one_email_from_one_connection_still_waits_a_minute(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 3; $i++) {
            $this->assertWrongPassword($this->login($user->email));
        }
        $this->assertRefused($this->login($user->email, 'password'));

        $this->travel(61)->seconds();
        $this->login($user->email, 'password');
        $this->assertAuthenticatedAs($user);
    }

    public function test_one_connection_cannot_try_many_accounts(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->assertWrongPassword($this->login("someone{$i}@example.com"));
        }
        $user = User::factory()->create();
        $this->assertRefused($this->login($user->email, 'password'));
        $this->assertStringContainsString('15 minutes', session('errors')->first('email'));

        // Other connections are not affected.
        $this->login($user->email, 'password', '10.0.0.2');
        $this->assertAuthenticatedAs($user);
    }

    public function test_one_account_cannot_be_tried_from_many_connections(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->assertWrongPassword($this->login($user->email, 'wrong', "10.0.1.{$i}"));
        }
        $this->assertRefused($this->login(strtoupper($user->email), 'password', '10.0.1.99'));

        $this->travel(16)->minutes();
        $this->login($user->email, 'password', '10.0.1.99');
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_email_without_an_account_gets_the_same_answers(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->assertWrongPassword($this->login('nobody@example.com', 'wrong', "10.0.1.{$i}"));
        }
        $this->assertRefused($this->login('nobody@example.com', 'wrong', '10.0.1.99'));
    }

    public function test_a_stranger_cannot_lock_customers_out_of_the_browser_they_use(): void
    {
        $user = User::factory()->create();
        $known = $this->login($user->email, 'password', '10.0.2.1')->getCookie('known_browser')->getValue();
        $this->post('/en/logout');

        for ($i = 0; $i < 5; $i++) {
            $this->login($user->email, 'wrong', "10.0.1.{$i}");
        }
        $this->assertRefused($this->login($user->email, 'password', '10.0.1.99'));

        $this->withCookie('known_browser', $known)->login($user->email, 'password', '10.0.2.1');
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_known_browser_has_its_own_limit_and_only_for_its_own_account(): void
    {
        [$mine, $other] = User::factory()->count(2)->create();
        $known = $this->login($mine->email, 'password')->getCookie('known_browser')->getValue();
        $this->post('/en/logout');
        $this->withCookie('known_browser', $known);

        foreach ([$mine, $other] as $n => $user) {
            for ($i = 0; $i < 5; $i++) {
                $this->assertWrongPassword($this->login($user->email, 'wrong', "10.0.{$n}.{$i}"));
            }
            $this->assertRefused($this->login($user->email, 'password', "10.0.{$n}.99"));
        }
    }

    public function test_correct_passwords_do_not_use_up_a_shared_connection(): void
    {
        foreach (User::factory()->count(10)->create() as $user) {
            $this->login($user->email, 'password');
            $this->assertAuthenticatedAs($user);
            $this->post('/en/logout');
        }
    }

    public function test_resetting_the_password_ends_the_wait_for_the_account(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->login($user->email, 'wrong', "10.0.1.{$i}");
        }
        $this->post('/en/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'a-new-secret-1', 'password_confirmation' => 'a-new-secret-1',
        ])->assertSessionHasNoErrors();

        $this->login($user->email, 'a-new-secret-1', '10.0.3.1');
        $this->assertAuthenticatedAs($user);
    }

    public function test_guessing_the_current_password_while_logged_in_is_limited(): void
    {
        config(['sportfit.rate_limits.password-check' => ['per_shopper' => 2, 'per_ip' => 100]]);
        $this->actingAs(User::factory()->create());

        $this->put('/en/password', ['current_password' => 'wrong'])->assertRedirect();
        $this->post('/en/confirm-password', ['password' => 'wrong'])->assertRedirect();
        $this->put('/en/password', ['current_password' => 'wrong'])->assertStatus(429);
        $this->delete('/en/profile', ['password' => 'wrong'])->assertStatus(429);
        $this->patch('/en/profile', ['email' => 'x@example.com', 'current_password' => 'wrong'])->assertStatus(429);
    }
}
