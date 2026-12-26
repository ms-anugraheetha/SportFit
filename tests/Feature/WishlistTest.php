<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Tests\Feature\Admin\AdminTestCase;

class WishlistTest extends AdminTestCase
{
    public function test_guests_are_sent_to_log_in_and_the_wishlist_page_is_private(): void
    {
        $product = $this->product('Kettlebell');

        $this->get('/en/account/wishlist')->assertRedirect();
        $this->get('/en/products')->assertSee('/en/wishlist/kettlebell/save', false);
        $this->get('/en/wishlist/kettlebell/save')->assertRedirect();
        $this->post('/en/wishlist/kettlebell')->assertRedirect();
        $this->assertSame(0, WishlistItem::count());
    }

    public function test_customer_can_save_and_remove_a_product(): void
    {
        $user = User::factory()->create();
        $product = $this->product('Kettlebell');

        $this->actingAs($user)->post('/en/wishlist/kettlebell')->assertSessionHas('success');
        $this->assertSame(1, WishlistItem::where('product_id', $product->id)->count());
        $this->actingAs($user)->get('/en/account/wishlist')->assertOk()->assertSee('Kettlebell');

        $this->actingAs($user)->post('/en/wishlist/kettlebell')->assertSessionHas('success');
        $this->assertSame(0, WishlistItem::count());
        $this->actingAs($user)->get('/en/account/wishlist')->assertSee('Your wishlist is empty.');
    }

    public function test_hearts_save_in_the_background_and_return_the_new_count(): void
    {
        $user = User::factory()->create();
        $this->product('Kettlebell');

        $this->actingAs($user)->postJson('/en/wishlist/kettlebell')
            ->assertOk()->assertJson(['saved' => true, 'count' => 1, 'message' => __('Saved to your wishlist.')]);
        $this->actingAs($user)->postJson('/en/wishlist/kettlebell')
            ->assertOk()->assertJson(['saved' => false, 'count' => 0, 'message' => __('Removed from your wishlist.')]);
        $this->assertSame(0, WishlistItem::count());

        $this->actingAs($user)->get('/en/products/kettlebell')->assertOk()
            ->assertSee('data-wishlist-toggle', false)
            ->assertSee('data-wishlist-count', false);
    }

    public function test_saving_after_login_adds_once_and_returns_to_the_product(): void
    {
        $user = User::factory()->create();
        $this->product('Kettlebell');

        $this->actingAs($user)->get('/en/wishlist/kettlebell/save')->assertRedirect('/en/products/kettlebell');
        $this->actingAs($user)->get('/en/wishlist/kettlebell/save');

        $this->assertSame(1, WishlistItem::count());
        $this->assertSame(1, Wishlist::count());
    }

    public function test_heart_then_creating_an_account_saves_the_product(): void
    {
        $product = $this->product('Kettlebell');

        $this->get('/en/wishlist/kettlebell/save')->assertRedirect('/en/login');
        $this->post('/en/register', [
            'first_name' => 'Sara', 'last_name' => 'Ali', 'email' => 'sara@example.com',
            'password' => 'password1', 'password_confirmation' => 'password1',
        ])->assertRedirect('/en/wishlist/kettlebell/save');
        $this->get('/en/wishlist/kettlebell/save')->assertRedirect('/en/products/kettlebell');

        $this->assertSame(1, WishlistItem::where('product_id', $product->id)->count());
    }

    public function test_hidden_products_cannot_be_saved_and_are_not_listed(): void
    {
        $user = User::factory()->create();
        $hidden = $this->product('Secret Rack');
        $hidden->update(['is_hidden' => true]);

        $this->actingAs($user)->post('/en/wishlist/secret-rack')->assertNotFound();

        $visible = $this->product('Plain Bench');
        $this->actingAs($user)->post('/en/wishlist/plain-bench');
        $visible->update(['is_hidden' => true]);

        $this->actingAs($user)->get('/en/account/wishlist')->assertDontSee('Plain Bench');
    }

    public function test_wishlists_are_private_to_each_customer(): void
    {
        $mine = User::factory()->create();
        $other = User::factory()->create();
        $this->product('Kettlebell');

        $this->actingAs($mine)->post('/en/wishlist/kettlebell');

        $this->actingAs($other)->get('/en/account/wishlist')->assertDontSee('Kettlebell');
    }

    public function test_wishlist_page_renders_in_arabic(): void
    {
        $this->actingAs(User::factory()->create())->get('/ar/account/wishlist')->assertOk()->assertSee('dir="rtl"', false);
    }
}
