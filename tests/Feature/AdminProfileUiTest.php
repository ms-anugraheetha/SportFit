<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProfileUiTest extends TestCase
{
    use RefreshDatabase;

    private function staff(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    public function test_owner_sees_every_admin_nav_group_and_dashboard_sections(): void
    {
        $this->actingAs($this->staff(Role::Owner))->get('/admin')
            ->assertOk()
            ->assertSee('id="admin-nav"', false)
            ->assertSee('Needs attention')
            ->assertSee('Recent orders')
            ->assertSee('Catalogue')
            ->assertSee('Settings')
            ->assertSee('aria-current="page"', false);
    }

    public function test_product_manager_does_not_see_order_or_settings_navigation(): void
    {
        $this->actingAs($this->staff(Role::ProductManager))->get('/admin')
            ->assertOk()
            ->assertSee('Products')
            ->assertDontSee('Recent orders')
            ->assertDontSee(route('admin.settings.edit'), false);
    }

    public function test_order_staff_does_not_see_catalogue_widgets(): void
    {
        $this->actingAs($this->staff(Role::OrderStaff))->get('/admin')
            ->assertOk()
            ->assertSee('Recent orders')
            ->assertDontSee('Low-stock variations');
    }

    public function test_profile_is_an_account_page_in_both_locales(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/en/profile')
            ->assertOk()
            ->assertSee('Personal details')
            ->assertSee('Recent orders')
            ->assertSee('Delivery address')
            ->assertSee('aria-current="page"', false)
            ->assertSee('confirm-user-deletion', false);

        $this->actingAs($user)->get('/ar/profile')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('البيانات الشخصية');
    }

    public function test_dashboard_page_still_renders_for_signed_in_customers(): void
    {
        $this->actingAs(User::factory()->create())->get('/en/dashboard')
            ->assertOk()
            ->assertSee(route('profile.edit'), false);
    }

    public function test_profile_and_account_views_use_logical_directions_only(): void
    {
        foreach (['profile', 'orders', 'wishlist'] as $dir) {
            foreach (glob(resource_path("views/$dir/**/*.blade.php")) + glob(resource_path("views/$dir/*.blade.php")) as $file) {
                $this->assertDoesNotMatchRegularExpression('/\b(?:ml|mr|pl|pr|left|right|text-left|text-right)-/', file_get_contents($file), $file);
            }
        }
    }
}
