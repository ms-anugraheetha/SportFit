<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\EmailChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/en/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/en/profile', [
                'first_name' => 'Test',
                'last_name' => 'User',
                'email' => 'test@example.com',
                'current_password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/en/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/en/profile', [
                'first_name' => 'Test',
                'last_name' => 'User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/en/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_changing_the_email_needs_the_password_and_warns_the_old_address(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'old@example.com']);
        $change = ['first_name' => 'Test', 'last_name' => 'User', 'email' => 'new@example.com'];

        $this->actingAs($user)->patch('/en/profile', $change)->assertSessionHasErrors('current_password');
        $this->patch('/ar/profile', $change + ['current_password' => 'wrong'])->assertSessionHasErrors(['current_password' => 'كلمة المرور غير صحيحة.']);
        $this->assertSame('old@example.com', $user->fresh()->email);
        Notification::assertNothingSent();

        $this->patch('/ar/profile', $change + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $user->fresh()->email);
        Notification::assertSentOnDemand(EmailChangedNotification::class, function ($notification, $channels, AnonymousNotifiable $to) {
            $html = (string) $notification->toMail($to)->render();

            return $to->routes['mail'] === 'old@example.com' && str_contains($html, '/ar/contact') && ! str_contains($html, 'new@example.com');
        });
    }

    public function test_staff_cannot_delete_their_own_account(): void
    {
        foreach (Role::cases() as $role) {
            $staff = User::factory()->create();
            $staff->forceFill(['role' => $role])->save();

            $this->actingAs($staff)->get('/en/profile')->assertOk()->assertDontSee('Delete Account');
            $this->delete('/en/profile', ['password' => 'password'])->assertForbidden();
            $this->assertNotSoftDeleted($staff);
        }

        $this->actingAs(User::factory()->create())->get('/en/profile')->assertSee('Delete Account');
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/en/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted($user);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/en/profile')
            ->delete('/en/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/en/profile');

        $this->assertNotNull($user->fresh());
    }
}
