<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\StaffInvitationNotification;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/** Staff accounts: the Owner adds people, changes roles and switches access off. */
class StaffTest extends AdminTestCase
{
    private const TEMPORARY = 'temporary-pass-1';

    private const OWN = 'my-own-password-2';

    private function form(array $changes = []): array
    {
        return $changes + [
            'first_name' => 'Sara', 'last_name' => 'Ali', 'email' => 'sara@example.com',
            'role' => 'order_staff', 'sign_in' => 'temporary', 'password' => self::TEMPORARY,
        ];
    }

    private function owner(): User
    {
        $this->actingAs($owner = $this->staff(Role::Owner));

        return $owner;
    }

    private function emailIsSetUp(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
    }

    public function test_only_the_owner_can_manage_staff(): void
    {
        $target = $this->staff(Role::OrderStaff);

        foreach ([Role::ProductManager, Role::OrderStaff] as $role) {
            $this->actingAs($this->staff($role));
            $this->get('/admin')->assertDontSee(route('admin.staff.index'), false);
            $this->get('/admin/staff')->assertForbidden();
            $this->post('/admin/staff', $this->form())->assertForbidden();
            $this->put("/admin/staff/{$target->id}", $this->form(['role' => 'owner']))->assertForbidden();
            $this->patch("/admin/staff/{$target->id}/access", ['active' => 0])->assertForbidden();
            $this->put("/admin/staff/{$target->id}/password", ['password' => self::TEMPORARY])->assertForbidden();
            $this->post("/admin/staff/{$target->id}/link")->assertForbidden();
        }
        $this->assertNull(User::firstWhere('email', 'sara@example.com'));

        $this->owner();
        $this->get('/admin')->assertSee(route('admin.staff.index'), false);
        $this->get('/admin/staff')->assertOk()->assertSee($target->email);
    }

    public function test_a_temporary_password_must_be_replaced_before_using_the_admin_panel(): void
    {
        $this->owner();
        $this->post('/admin/staff', $this->form(['email' => ' Sara@Example.com ']))->assertSessionHasNoErrors()->assertRedirect('/admin/staff');
        $sara = User::firstWhere('email', 'sara@example.com');
        $this->assertSame(Role::OrderStaff, $sara->role);
        $this->assertTrue($sara->must_change_password);

        auth()->logout();
        $this->post('/en/login', ['email' => 'sara@example.com', 'password' => self::TEMPORARY])->assertSessionHasNoErrors();
        $this->get('/admin/orders')->assertRedirect('/admin/password');
        $this->get('/admin/password')->assertOk()->assertSee('At least 12 characters');

        $change = fn (string $password) => $this->from('/admin/password')->put('/en/password', [
            'current_password' => self::TEMPORARY, 'password' => $password, 'password_confirmation' => $password,
        ]);
        $change(self::TEMPORARY)->assertSessionHasErrorsIn('updatePassword', ['password' => 'Choose a password that is not the temporary one.']);
        $change(self::OWN)->assertSessionHasNoErrors()->assertRedirect('/admin/password');
        $this->get('/admin/password')->assertRedirect('/admin');
        $this->get('/admin/orders')->assertOk();
    }

    public function test_logging_in_does_not_clear_the_temporary_mark(): void
    {
        $sara = $this->staff(Role::OrderStaff);
        // A hash with another cost is rehashed by the framework at login.
        DB::table('users')->where('id', $sara->id)->update(['password' => $old = Hash::make(self::TEMPORARY, ['rounds' => 5]), 'must_change_password' => true]);

        $this->post('/en/login', ['email' => $sara->email, 'password' => self::TEMPORARY])->assertSessionHasNoErrors();
        $this->assertNotSame($old, $sara->fresh()->password);
        $this->assertTrue($sara->fresh()->must_change_password);
    }

    public function test_new_staff_can_choose_their_password_from_an_emailed_link_for_three_days(): void
    {
        $this->emailIsSetUp();
        $this->owner();
        $this->post('/admin/staff', $this->form(['sign_in' => 'link', 'password' => null]))->assertSessionHasNoErrors();
        $sara = User::firstWhere('email', 'sara@example.com');
        $this->assertNull($sara->password);

        $token = null;
        Notification::assertSentTo($sara, StaffInvitationNotification::class, function ($invitation) use ($sara, &$token) {
            $token = $invitation->token;
            $html = $invitation->toMail($sara)->render();
            $this->assertStringContainsString('This link works for 3 days.', $html);
            $this->assertStringContainsString('/en/reset-password/'.$token, $html);
            $this->assertInstanceOf(ShouldBeEncrypted::class, $invitation);

            return true;
        });

        auth()->logout();
        $this->post('/en/login', ['email' => $sara->email, 'password' => 'anything-at-all-1'])->assertSessionHasErrors('email');
        $choose = fn () => $this->post('/en/reset-password', [
            'token' => $token, 'email' => $sara->email, 'password' => self::OWN, 'password_confirmation' => self::OWN,
        ]);

        $this->travel(4)->days();
        $choose()->assertSessionHasErrors('email');
        $this->travelBack();
        $this->travel(2)->days();
        $choose()->assertSessionHasNoErrors();

        $this->post('/en/login', ['email' => $sara->email, 'password' => self::OWN])->assertSessionHasNoErrors();
        $this->get('/admin/orders')->assertOk();
    }

    public function test_the_link_option_needs_working_email(): void
    {
        $this->owner();   // tests use the "array" mailer, which sends nothing
        $this->get('/admin/staff/create')->assertOk()->assertDontSee('Email them a link');
        $this->post('/admin/staff', $this->form(['sign_in' => 'link']))->assertSessionHasErrors('sign_in');
        $this->assertNull(User::firstWhere('email', 'sara@example.com'));

        $sara = $this->staff(Role::OrderStaff);
        $this->get("/admin/staff/{$sara->id}/edit")->assertOk()->assertDontSee('Email them a link');
        $this->post("/admin/staff/{$sara->id}/link")->assertNotFound();
    }

    public function test_the_owner_can_send_a_link_again(): void
    {
        $this->emailIsSetUp();
        $this->owner();
        $sara = $this->staff(Role::OrderStaff);

        $this->get("/admin/staff/{$sara->id}/edit")->assertSee('Email them a link');
        $this->post("/admin/staff/{$sara->id}/link")->assertSessionHas('success');
        $this->post("/admin/staff/{$sara->id}/link")->assertSessionHas('error');   // once a minute
        Notification::assertSentToTimes($sara, ResetPasswordNotification::class, 1);
    }

    public function test_details_are_checked(): void
    {
        $this->owner();
        User::factory()->create(['email' => 'customer@example.com']);
        User::factory()->create(['email' => 'Deleted@Example.com'])->delete();

        foreach ([
            'first_name' => '', 'email' => 'customer@example.com', 'role' => 'admin', 'password' => 'short-1',
        ] as $field => $value) {
            $this->post('/admin/staff', $this->form([$field => $value]))->assertSessionHasErrors($field);
        }
        $this->post('/admin/staff', $this->form(['email' => 'deleted@example.com']))->assertSessionHasErrors('email');

        $customer = User::firstWhere('email', 'customer@example.com');
        $this->assertNull($customer->role);
        $this->get("/admin/staff/{$customer->id}/edit")->assertNotFound();
        $this->put("/admin/staff/{$customer->id}", $this->form())->assertNotFound();
    }

    public function test_a_role_change_applies_at_once(): void
    {
        $sara = $this->staff(Role::OrderStaff);
        $this->actingAs($sara)->get('/admin/products')->assertForbidden();

        $this->owner();
        $this->put("/admin/staff/{$sara->id}", $this->form(['email' => $sara->email, 'role' => 'product_manager']))->assertSessionHasNoErrors();

        $this->actingAs($sara->fresh())->get('/admin/products')->assertOk();
        $this->get('/admin/orders')->assertForbidden();
    }

    public function test_switching_access_off_logs_the_person_out_and_blocks_login_until_it_is_on_again(): void
    {
        $sara = $this->staff(Role::OrderStaff);
        $login = fn () => $this->post('/en/login', ['email' => $sara->email, 'password' => 'password']);
        $login()->assertSessionHasNoErrors();
        $this->get('/admin/orders')->assertOk();

        // The Owner switches it off on another device.
        $sara->fresh()->update(['status' => User::INACTIVE]);
        app('auth')->forgetGuards();
        $this->get('/admin/orders')->assertRedirect('/en/login');
        $this->assertGuest();
        $login()->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->owner();
        $this->get('/admin/staff')->assertSee('Access off');
        $this->patch("/admin/staff/{$sara->id}/access", ['active' => 1])->assertSessionHas('success');
        $this->assertTrue($sara->fresh()->isActive());
        $this->patch("/admin/staff/{$sara->id}/access", ['active' => 0])->assertSessionHas('success');
        $this->assertFalse($sara->fresh()->isActive());

        $this->patch("/admin/staff/{$sara->id}/access", ['active' => 1]);
        auth()->logout();
        $login()->assertSessionHasNoErrors();
    }

    public function test_owners_cannot_change_their_own_role_or_access(): void
    {
        $owner = $this->owner();

        $this->get("/admin/staff/{$owner->id}/edit")->assertForbidden();
        $this->put("/admin/staff/{$owner->id}", $this->form(['role' => 'order_staff']))->assertForbidden();
        $this->patch("/admin/staff/{$owner->id}/access", ['active' => 0])->assertForbidden();
        $this->assertSame(Role::Owner, $owner->fresh()->role);
        $this->assertTrue($owner->fresh()->isActive());
    }

    public function test_staff_alerts_skip_an_owner_without_access(): void
    {
        $old = $this->staff(Role::Owner);
        $new = $this->owner();
        $this->assertSame($old->email, Setting::staffEmail());

        $this->patch("/admin/staff/{$old->id}/access", ['active' => 0])->assertSessionHasNoErrors();
        $this->assertSame($new->email, Setting::staffEmail());
    }
}
