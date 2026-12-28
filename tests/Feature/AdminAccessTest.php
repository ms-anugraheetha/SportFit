<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(?Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/en/login');
    }

    public function test_customers_cannot_open_the_admin_panel(): void
    {
        $this->actingAs($this->userWithRole(null))->get('/admin')->assertForbidden();
    }

    public function test_every_staff_role_can_open_the_admin_panel(): void
    {
        foreach (Role::cases() as $role) {
            $this->actingAs($this->userWithRole($role))->get('/admin')->assertOk();
        }
    }

    public function test_the_shop_links_to_the_admin_panel_for_staff_only(): void
    {
        $link = 'href="'.route('admin.dashboard').'"';

        // Once in the desktop header and once in the phone menu
        foreach (Role::cases() as $role) {
            $html = $this->actingAs($this->userWithRole($role))->get('/en')->assertOk()->getContent();
            $this->assertSame(2, substr_count($html, $link), $role->value);
        }

        $this->actingAs($this->userWithRole(null))->get('/en')->assertOk()->assertDontSee($link, false);
        auth()->logout();
        $this->get('/en')->assertOk()->assertDontSee($link, false);
    }

    public function test_role_is_not_mass_assignable(): void
    {
        $user = User::factory()->create();
        $user->fill(['role' => Role::Owner->value])->save();

        $this->assertNull($user->fresh()->role);
    }

    public function test_permissions_follow_the_approved_roles(): void
    {
        $owner = $this->userWithRole(Role::Owner);
        $products = $this->userWithRole(Role::ProductManager);
        $orders = $this->userWithRole(Role::OrderStaff);
        $customer = $this->userWithRole(null);

        // Owner: everything
        foreach (['access-admin', 'manage-catalogue', 'manage-orders', 'view-customers', 'manage-settings'] as $ability) {
            $this->assertTrue(Gate::forUser($owner)->allows($ability), "owner / $ability");
        }

        // Product Manager: catalogue only
        $this->assertTrue(Gate::forUser($products)->allows('manage-catalogue'));
        $this->assertFalse(Gate::forUser($products)->allows('manage-orders'));
        $this->assertFalse(Gate::forUser($products)->allows('view-customers'));
        $this->assertFalse(Gate::forUser($products)->allows('manage-settings'));

        // Order Staff: orders and customer details, no catalogue or settings
        $this->assertTrue(Gate::forUser($orders)->allows('manage-orders'));
        $this->assertTrue(Gate::forUser($orders)->allows('view-customers'));
        $this->assertFalse(Gate::forUser($orders)->allows('manage-catalogue'));
        $this->assertFalse(Gate::forUser($orders)->allows('manage-settings'));

        // Customers: nothing
        $this->assertFalse(Gate::forUser($customer)->allows('access-admin'));
    }
}
