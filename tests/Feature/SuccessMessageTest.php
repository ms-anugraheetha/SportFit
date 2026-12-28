<?php

namespace Tests\Feature;

use App\Enums\Role;
use Tests\Feature\Admin\AdminTestCase;

/** Success messages use the dark pop-up (admin) or the sand note (forms and login pages), never a green box. */
class SuccessMessageTest extends AdminTestCase
{
    public function test_admin_success_message_is_a_pop_up_with_a_close_button(): void
    {
        $this->actingAs($this->staff(Role::Owner))->get('/admin/orders')->assertDontSee('Close message');

        $this->withSession(['success' => 'Order <b>SPF-1</b> is now Shipped.'])
            ->get('/admin/orders')
            ->assertOk()
            ->assertSee('Order <b>SPF-1</b> is now Shipped.')
            ->assertSee('aria-label="Close message"', false)
            ->assertDontSee('border-green-600', false);
    }

    public function test_messages_on_forms_and_login_pages_stay_on_the_page(): void
    {
        foreach (['/en/contact' => 'success', '/ar/login' => 'status', '/en/forgot-password' => 'status'] as $url => $key) {
            $this->withSession([$key => 'It worked.'])->get($url)
                ->assertOk()
                ->assertSee('It worked.')
                ->assertDontSee('bg-green-', false);
        }
    }
}
