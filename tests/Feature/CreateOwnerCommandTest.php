<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The first Owner on a new environment is created by a prompt-only command. */
class CreateOwnerCommandTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery-9';

    public function test_creates_an_owner_with_a_hashed_password(): void
    {
        $this->artisan('sportfit:create-owner', ['email' => 'boss@example.com'])
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertSuccessful();

        $user = User::where('email', 'boss@example.com')->firstOrFail();
        $this->assertSame(Role::Owner, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotSame(self::PASSWORD, $user->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_refuses_when_an_owner_already_exists(): void
    {
        User::factory()->create()->forceFill(['role' => Role::Owner])->save();

        $this->artisan('sportfit:create-owner', ['email' => 'second@example.com'])->assertFailed();

        $this->assertSame(1, User::where('role', Role::Owner)->count());
        $this->assertNull(User::where('email', 'second@example.com')->first());
    }

    public function test_rejects_a_short_password_a_mismatch_and_a_used_email(): void
    {
        $this->artisan('sportfit:create-owner', ['email' => 'a@example.com'])
            ->expectsQuestion('Password', 'short')
            ->assertFailed();

        $this->artisan('sportfit:create-owner', ['email' => 'a@example.com'])
            ->expectsQuestion('Password', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD.'x')
            ->assertFailed();

        User::factory()->create(['email' => 'taken@example.com']);
        $this->artisan('sportfit:create-owner', ['email' => 'taken@example.com'])->assertFailed();

        $this->assertSame(0, User::where('role', Role::Owner)->count());
    }

    public function test_will_not_run_without_a_prompt(): void
    {
        $this->artisan('sportfit:create-owner', ['email' => 'ci@example.com', '--no-interaction' => true])->assertFailed();

        $this->assertNull(User::where('email', 'ci@example.com')->first());
    }
}
