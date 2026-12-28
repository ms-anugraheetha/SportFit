<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** Password rules, verification email and reminder, and the reset link. */
class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const GOOD = 'training-day-7';

    private function register(string $password, string $locale = 'en', string $email = 'new@example.com')
    {
        return $this->post("/{$locale}/register", [
            'first_name' => 'Test', 'last_name' => 'User', 'email' => $email,
            'password' => $password, 'password_confirmation' => $password,
        ]);
    }

    private function mails(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()->map(fn ($sent) => $sent->getOriginalMessage())->all();
    }

    private function linkIn($mail): string
    {
        preg_match('/href="([^"]+)"/', $mail->getHtmlBody(), $match);

        return html_entity_decode($match[1]);
    }

    public function test_weak_passwords_are_refused_with_a_message_in_the_page_language(): void
    {
        $this->register('abc1234')->assertSessionHasErrors(['password' => 'The password must be at least 8 characters.']);
        $this->register('12345678')->assertSessionHasErrors(['password' => 'The password must include a letter.']);
        $this->register('password')->assertSessionHasErrors(['password' => 'The password must include a number.']);
        $this->register('12345678', 'ar')->assertSessionHasErrors(['password' => 'يجب أن تحتوي كلمة المرور على حرف.']);
        $this->assertSame(0, User::count());

        $this->register(self::GOOD)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::GOOD, User::sole()->password));
    }

    public function test_leaked_passwords_are_refused_and_only_part_of_the_hash_is_sent(): void
    {
        config(['sportfit.password_leak_check' => true]);
        $hash = strtoupper(sha1(self::GOOD));
        Http::fake(['api.pwnedpasswords.com/*' => Http::response(substr($hash, 5).':42')]);

        $this->register(self::GOOD)->assertSessionHasErrors(['password' => 'This password has appeared in a data leak. Please choose a different one.']);

        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/range/'.substr($hash, 0, 5)));
        Http::assertSentCount(1);
    }

    public function test_registration_still_works_when_the_leak_service_is_down(): void
    {
        config(['sportfit.password_leak_check' => true]);
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'));

        $this->register(self::GOOD)->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_staff_need_a_longer_password_than_customers(): void
    {
        $staff = User::factory()->create();
        $staff->forceFill(['role' => Role::OrderStaff])->save();
        $change = fn (string $password) => $this->put('/en/password', [
            'current_password' => 'password', 'password' => $password, 'password_confirmation' => $password,
        ]);

        $this->actingAs($staff);
        $change('short-pw-1')->assertSessionHasErrorsIn('updatePassword', ['password' => 'The password must be at least 12 characters.']);
        $this->get('/en/profile')->assertSee('At least 12 characters');
        $change('long-enough-pw-1')->assertSessionHasNoErrors();

        // The reset link applies the same rule, but only to someone holding a genuine link.
        auth()->logout();
        $reset = fn (string $token) => $this->post('/en/reset-password', [
            'token' => $token, 'email' => $staff->email, 'password' => 'short-pw-1', 'password_confirmation' => 'short-pw-1',
        ]);
        $reset('made-up')->assertSessionHasErrors('email')->assertSessionDoesntHaveErrors('password');
        $reset(Password::createToken($staff))->assertSessionHasErrors(['password' => 'The password must be at least 12 characters.']);
    }

    public function test_registering_sends_one_verification_email_whose_link_works(): void
    {
        foreach (['en' => 'Verify your email address', 'ar' => 'تأكيد عنوان بريدك الإلكتروني'] as $locale => $subject) {
            $before = count($this->mails());
            $this->register(self::GOOD, $locale, "{$locale}@example.com");
            $this->assertCount($before + 1, $this->mails());

            $mail = $this->mails()[$before];
            $this->assertSame($subject, $mail->getSubject());
            $this->assertStringContainsString($locale === 'ar' ? 'dir="rtl"' : 'dir="ltr"', $mail->getHtmlBody());
            $this->assertStringContainsString("/{$locale}/verify-email/", $link = $this->linkIn($mail));

            $user = User::firstWhere('email', "{$locale}@example.com");
            $this->assertFalse($user->hasVerifiedEmail());
            $this->get($link)->assertRedirect()->assertSessionHas('success');
            $this->assertTrue($user->fresh()->hasVerifiedEmail());
            auth()->logout();
        }
    }

    public function test_unverified_customers_see_a_reminder_but_are_never_blocked(): void
    {
        $this->actingAs($user = User::factory()->unverified()->create());

        foreach (['dashboard', 'account/orders', 'account/wishlist'] as $page) {
            $this->get("/en/{$page}")->assertOk()->assertSee('Please verify your email address');
        }
        $this->get('/ar/dashboard')->assertOk()->assertSee('يرجى تأكيد بريدك الإلكتروني');
        $this->get('/en/profile')->assertOk()->assertSee('Your email address is unverified.');
        $this->get('/en/checkout')->assertDontSee('Please verify your email address');

        $user->markEmailAsVerified();
        $this->get('/en/dashboard')->assertOk()->assertDontSee('Please verify your email address');
    }

    public function test_changing_the_email_address_sends_a_link_to_the_new_one(): void
    {
        Notification::fake();
        $this->actingAs($user = User::factory()->create());

        $this->patch('/en/profile', ['first_name' => 'Test', 'last_name' => 'User', 'email' => $user->email]);
        Notification::assertNothingSent();

        $this->patch('/en/profile', ['first_name' => 'Test', 'last_name' => 'User', 'email' => 'changed@example.com', 'current_password' => 'password']);
        Notification::assertSentToTimes($user, VerifyEmailNotification::class, 1);
    }

    public function test_reset_email_is_in_the_page_language_and_its_link_works(): void
    {
        $user = User::factory()->create();
        $this->post('/ar/forgot-password', ['email' => $user->email]);

        $mail = $this->mails()[0];
        $this->assertSame('إعادة تعيين كلمة المرور', $mail->getSubject());
        $this->assertStringContainsString('تنتهي صلاحية هذا الرابط خلال 60 دقيقة', $mail->getHtmlBody());
        $this->assertStringContainsString('/ar/reset-password/', $link = $this->linkIn($mail));
        $this->get($link)->assertOk()->assertSee('value="'.$user->email.'"', false);

        $token = basename(parse_url($link, PHP_URL_PATH));
        $send = fn () => $this->post('/ar/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => self::GOOD, 'password_confirmation' => self::GOOD,
        ]);
        $send()->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(self::GOOD, $user->fresh()->password));
        $send()->assertSessionHasErrors('email');   // a link works once
    }

    public function test_reset_pages_never_reveal_whether_an_account_exists(): void
    {
        $user = User::factory()->create();
        $answers = [];
        foreach ([$user->email, $user->email, 'nobody@example.com'] as $email) {
            $this->post('/en/forgot-password', ['email' => $email])->assertSessionHasNoErrors();
            $answers[] = session('status');
        }
        $this->assertCount(1, array_unique($answers));

        foreach ([$user->email, 'nobody@example.com'] as $email) {
            $this->post('/en/reset-password', ['token' => 'x', 'email' => $email, 'password' => self::GOOD, 'password_confirmation' => self::GOOD])
                ->assertSessionHasErrors(['email' => 'This reset link is not valid or has expired. Please ask for a new one.']);
        }
    }

    public function test_account_emails_are_queued_and_the_reset_token_is_encrypted_there(): void
    {
        $this->assertInstanceOf(ShouldQueue::class, new VerifyEmailNotification('en'));
        $this->assertInstanceOf(ShouldQueue::class, new ResetPasswordNotification('token', 'en'));
        $this->assertInstanceOf(ShouldBeEncrypted::class, new ResetPasswordNotification('token', 'en'));
    }

    public function test_a_password_change_logs_out_other_devices_but_not_this_one(): void
    {
        $user = User::factory()->create();
        $this->post('/en/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/en/profile')->assertOk();

        // Changed on this device: still logged in.
        $this->put('/en/password', ['current_password' => 'password', 'password' => self::GOOD, 'password_confirmation' => self::GOOD])->assertSessionHasNoErrors();
        app('auth')->forgetGuards();
        $this->get('/en/profile')->assertOk();

        // Changed somewhere else: logged out here.
        $user->fresh()->update(['password' => 'changed-elsewhere-1']);
        app('auth')->forgetGuards();
        $this->get('/en/profile')->assertRedirect('/en/login');
        $this->assertGuest();
    }
}
