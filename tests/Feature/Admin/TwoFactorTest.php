<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;

/** Second login step for staff. It is switched off for the other tests (phpunit.xml). */
class TwoFactorTest extends AdminTestCase
{
    private const STEP = '/admin/two-factor';

    protected function setUp(): void
    {
        parent::setUp();
        config(['sportfit.staff_two_factor' => true]);
    }

    /** What the phone shows, `$steps` × 30 seconds from now. */
    private function appCode(string $secret, int $steps = 0): string
    {
        $totp = new Google2FA;

        return $totp->oathTotp($secret, $totp->getTimestamp() + $steps);
    }

    /** @return array{0: User, 1: string, 2: list<string>} someone who set it up earlier and is logged out */
    private function enrolled(Role $role = Role::Owner): array
    {
        $user = $this->staff($role);
        $this->login($user);
        $this->get(self::STEP)->assertOk();
        $secret = app(TwoFactorService::class)->pendingSecret();
        $this->post(self::STEP.'/enable', ['code' => $this->appCode($secret, -1)])->assertRedirect(self::STEP.'/codes');
        $codes = session('backup_codes');
        $this->post('/en/logout');

        return [$user->refresh(), $secret, $codes];
    }

    private function login(User $user): TestResponse
    {
        return $this->post('/en/login', ['email' => $user->email, 'password' => 'password']);
    }

    private function verify(string $code): TestResponse
    {
        return $this->post(self::STEP.'/verify', ['code' => $code]);
    }

    public function test_first_login_sets_up_the_app_and_shows_backup_codes_once(): void
    {
        $user = $this->staff(Role::OrderStaff);
        $this->login($user);
        $this->get('/admin')->assertRedirect(self::STEP);
        $this->get(self::STEP)->assertOk()->assertSee('<svg', false)->assertSee('Scan this');

        $secret = app(TwoFactorService::class)->pendingSecret();
        $this->post(self::STEP.'/enable', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($user->refresh()->hasTwoFactor());

        $this->post(self::STEP.'/enable', ['code' => $this->appCode($secret)])->assertRedirect(self::STEP.'/codes');
        $codes = session('backup_codes');
        $this->assertCount(8, array_unique($codes));
        $this->get(self::STEP.'/codes')->assertOk()->assertSee($codes[0]);
        $this->get(self::STEP.'/codes')->assertRedirect(self::STEP.'/manage');
        $this->get('/admin')->assertOk();

        // The database holds neither the key nor the codes in readable form.
        $row = json_encode(DB::table('users')->find($user->id));
        $this->assertStringNotContainsString($secret, $row);
        $this->assertStringNotContainsString(str_replace(' ', '', $codes[0]), $row);
    }

    public function test_a_password_alone_opens_no_page_that_needs_a_login(): void
    {
        [$user] = $this->enrolled();
        $this->login($user);

        $open = ['logout', 'admin.two-factor.show', 'admin.two-factor.enable', 'admin.two-factor.verify'];
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            if (! in_array('auth', $route->gatherMiddleware(), true) || in_array($route->getName(), $open, true)) {
                continue;
            }
            $uri = '/'.preg_replace(['/\{locale\}/', '/\{format\}/', '/\{\w+\??\}/'], ['en', 'csv', '1'], $route->uri());
            $this->call($route->methods()[0], $uri)->assertRedirect(self::STEP);
            $checked++;
        }
        $this->assertGreaterThan(80, $checked);

        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'admin')) {
                $this->assertContains('auth', $route->gatherMiddleware(), $route->uri());
            }
        }

        $this->getJson('/admin')->assertForbidden();
        $this->get('/en')->assertOk();
    }

    public function test_the_code_from_the_app_opens_the_page_they_wanted(): void
    {
        [$user, $secret] = $this->enrolled();
        $this->login($user);
        $this->get('/admin/settings')->assertRedirect(self::STEP);
        $this->get(self::STEP)->assertOk()->assertSee('Enter your code')->assertDontSee('<svg class="qr', false);

        $this->verify('123')->assertSessionHasErrors('code');
        $this->get('/admin/settings')->assertRedirect(self::STEP);
        $this->verify($this->appCode($secret))->assertRedirect('/admin/settings');
        $this->get('/admin/settings')->assertOk();
    }

    public function test_an_app_code_works_only_once_and_not_for_long(): void
    {
        [$user, $secret] = $this->enrolled();
        $code = $this->appCode($secret);
        $this->login($user);
        $this->verify($code)->assertRedirect('/admin');
        $this->post('/en/logout');

        $this->login($user);
        $this->verify($code)->assertSessionHasErrors('code');
        $this->verify($this->appCode($secret, 5))->assertSessionHasErrors('code');
        $this->get('/admin')->assertRedirect(self::STEP);
    }

    public function test_a_backup_code_works_once(): void
    {
        [$user, , $codes] = $this->enrolled();
        $this->login($user);
        $this->verify($codes[3]);
        $this->get('/admin')->assertOk();
        $this->assertCount(7, $user->refresh()->two_factor_backup_codes);
        $this->post('/en/logout');

        $this->login($user);
        $this->verify($codes[3])->assertSessionHasErrors('code');
        $this->verify(str_replace(' ', '', $codes[4]));
        $this->get('/admin')->assertOk();
    }

    public function test_guessing_stops_after_five_wrong_codes_whatever_the_connection(): void
    {
        [$user, $secret] = $this->enrolled();
        $this->login($user);
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->verify('000000')->assertSessionHasErrors('code');
        }
        $this->verify($this->appCode($secret));
        $this->get(self::STEP)->assertSee('Too many wrong codes. Please try again in 15 minutes.');

        $this->travel(16)->minutes();
        $this->verify($this->appCode($secret, 0))->assertSessionHasNoErrors();
    }

    public function test_customers_are_never_asked(): void
    {
        $customer = User::factory()->create();
        $this->login($customer);
        $this->get('/en/profile')->assertOk();
        $this->get(self::STEP)->assertForbidden();
    }

    public function test_an_app_that_is_already_connected_cannot_be_replaced_with_only_the_password(): void
    {
        [$user] = $this->enrolled();
        $this->login($user);
        $secret = app(TwoFactorService::class)->pendingSecret();
        $this->post(self::STEP.'/enable', ['code' => $this->appCode($secret)])->assertForbidden();
        $this->put(self::STEP.'/manage', ['change' => 'phone', 'code' => '1'])->assertRedirect(self::STEP);
    }

    public function test_staff_can_make_new_backup_codes_or_connect_a_new_phone(): void
    {
        [$user, $secret, $old] = $this->enrolled();
        $this->login($user);
        $this->verify($this->appCode($secret));
        $this->get(self::STEP.'/manage')->assertOk()->assertSee('8</strong> of 8', false);

        $this->put(self::STEP.'/manage', ['change' => 'codes', 'code' => '000000'])->assertSessionHasErrors('code');
        $this->put(self::STEP.'/manage', ['change' => 'codes', 'code' => $old[0]])->assertRedirect(self::STEP.'/codes');
        $new = session('backup_codes');
        $this->put(self::STEP.'/manage', ['change' => 'codes', 'code' => $old[1]])->assertSessionHasErrors('code');

        $this->put(self::STEP.'/manage', ['change' => 'phone', 'code' => $new[0]])->assertRedirect(self::STEP);
        $this->assertFalse($user->refresh()->hasTwoFactor());
        $this->get('/admin')->assertRedirect(self::STEP);
        $this->get(self::STEP)->assertSee('Scan this');
        $this->assertNotSame($secret, app(TwoFactorService::class)->pendingSecret());
    }

    public function test_an_owner_can_reset_it_for_staff_but_other_roles_cannot(): void
    {
        [$staff] = $this->enrolled(Role::OrderStaff);
        [$owner, $secret] = $this->enrolled();
        $this->login($owner);
        $this->verify($this->appCode($secret));

        $this->get("/admin/staff/{$staff->id}/edit")->assertOk()->assertSee('Reset second login step');
        $this->delete("/admin/staff/{$staff->id}/two-factor")->assertRedirect('/admin/staff');
        $this->assertFalse($staff->refresh()->hasTwoFactor());
        $this->get('/admin/staff')->assertSee('Phone code not set up yet');
        $this->delete("/admin/staff/{$owner->id}/two-factor")->assertForbidden();

        config(['sportfit.staff_two_factor' => false]);
        $this->actingAs($staff)->delete("/admin/staff/{$owner->id}/two-factor")->assertForbidden();
        $this->assertTrue($owner->refresh()->hasTwoFactor());
    }

    public function test_the_server_command_lets_the_only_owner_back_in(): void
    {
        [$owner] = $this->enrolled();
        // Also when the saved key can no longer be read, for example after APP_KEY was changed.
        DB::table('users')->where('id', $owner->id)->update(['two_factor_secret' => 'unreadable']);

        $this->artisan('sportfit:reset-two-factor', ['email' => 'nobody@example.com'])->assertFailed();
        $this->artisan('sportfit:reset-two-factor', ['email' => strtoupper($owner->email)])->assertSuccessful();

        $this->login($owner);
        $this->get(self::STEP)->assertOk()->assertSee('Scan this');
    }

    public function test_it_cannot_be_switched_off_in_production(): void
    {
        config(['sportfit.staff_two_factor' => false]);
        $service = app(TwoFactorService::class);
        $this->assertFalse($service->required($this->staff()));
        $this->app['env'] = 'production';
        $this->assertTrue($service->required($this->staff()));
        $this->assertFalse($service->required(User::factory()->create()));
    }

    public function test_new_staff_do_the_step_and_then_replace_their_temporary_password(): void
    {
        $user = $this->staff(Role::ProductManager);
        $user->forceFill(['must_change_password' => true])->save();
        $this->login($user);
        $this->get('/admin')->assertRedirect(self::STEP);
        $this->get(self::STEP);
        $this->post(self::STEP.'/enable', ['code' => $this->appCode(app(TwoFactorService::class)->pendingSecret())]);
        $this->get('/admin')->assertRedirect('/admin/password');
        $this->put('/en/password', ['current_password' => 'password', 'password' => 'my-own-secret-1', 'password_confirmation' => 'my-own-secret-1']);
        $this->get('/admin')->assertOk();
    }
}
