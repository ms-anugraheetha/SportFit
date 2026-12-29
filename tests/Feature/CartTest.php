<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\User;
use App\Services\CartService;
use Tests\Feature\Admin\AdminTestCase;

class CartTest extends AdminTestCase
{
    private function buyable(int $stock = 10)
    {
        return $this->variant($this->product('Bench'), ['stock_quantity' => $stock, 'sku' => 'B-'.$stock.uniqid()]);
    }

    public function test_guest_can_add_to_cart_and_gets_a_cart_cookie(): void
    {
        $variant = $this->buyable();

        $response = $this->post('/en/cart', ['product_variant_id' => $variant->id, 'quantity' => 2]);

        $response->assertSessionHas('success');
        $response->assertCookie(CartService::COOKIE);
        $cart = Cart::whereNull('user_id')->firstOrFail();
        $this->assertSame(2, $cart->items()->first()->quantity);
    }

    public function test_guest_sees_their_cart_by_cookie(): void
    {
        $variant = $this->buyable();
        $cart = Cart::create(['session_id' => str_repeat('a', 40)]);
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        // Without the cookie the cart is empty (checked first: the test client keeps cookies once set).
        $this->get('/en/cart')->assertOk()->assertSee('Your Cart')->assertDontSee('KWD 12.500');

        $this->withCookie(CartService::COOKIE, str_repeat('a', 40))
            ->get('/en/cart')->assertOk()->assertSee('Bench')->assertSee('KWD 12.500');
    }

    public function test_quantity_cannot_exceed_stock(): void
    {
        $variant = $this->buyable(3);

        $this->post('/en/cart', ['product_variant_id' => $variant->id, 'quantity' => 4])->assertSessionHas('error');
        $this->assertSame(0, Cart::count());

        $this->post('/en/cart', ['product_variant_id' => $variant->id, 'quantity' => 2])->assertSessionHas('success');
    }

    public function test_out_of_stock_hidden_and_inactive_items_cannot_be_added(): void
    {
        $out = $this->buyable(0);
        $this->post('/en/cart', ['product_variant_id' => $out->id, 'quantity' => 1])->assertSessionHas('error');

        $hiddenProduct = $this->product('Secret');
        $hiddenProduct->update(['is_hidden' => true]);
        $hidden = $this->variant($hiddenProduct, ['sku' => 'H-1']);
        $this->post('/en/cart', ['product_variant_id' => $hidden->id, 'quantity' => 1])->assertSessionHas('error');

        $inactive = $this->variant($this->product('Old'), ['sku' => 'I-1', 'is_active' => false]);
        $this->post('/en/cart', ['product_variant_id' => $inactive->id, 'quantity' => 1])->assertSessionHas('error');

        $this->assertSame(0, Cart::count());
    }

    public function test_guest_cannot_change_someone_elses_cart_item(): void
    {
        $variant = $this->buyable();
        $other = Cart::create(['session_id' => str_repeat('b', 40)]);
        $item = $other->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        $this->withCookie(CartService::COOKIE, str_repeat('a', 40))->delete("/en/cart/{$item->id}")->assertForbidden();
        $this->patch("/en/cart/{$item->id}", ['quantity' => 2])->assertForbidden();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id]);
    }

    public function test_item_can_be_updated_and_removed(): void
    {
        $variant = $this->buyable();
        $token = str_repeat('c', 40);
        $cart = Cart::create(['session_id' => $token]);
        $item = $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);

        $this->withCookie(CartService::COOKIE, $token)->patch("/en/cart/{$item->id}", ['quantity' => 4])->assertSessionHas('success');
        $this->assertSame(4, $item->fresh()->quantity);

        $this->withCookie(CartService::COOKIE, $token)->patch("/en/cart/{$item->id}", ['quantity' => 99])->assertSessionHas('error');

        $this->withCookie(CartService::COOKIE, $token)->delete("/en/cart/{$item->id}");
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_guest_cart_merges_into_account_cart_on_login(): void
    {
        $variant = $this->buyable(5);
        $token = str_repeat('d', 40);
        $guest = Cart::create(['session_id' => $token]);
        $guest->items()->create(['product_variant_id' => $variant->id, 'quantity' => 4]);

        $user = User::factory()->create();
        $mine = Cart::create(['user_id' => $user->id]);
        $mine->items()->create(['product_variant_id' => $variant->id, 'quantity' => 3]);

        $this->withCookie(CartService::COOKIE, $token)->post('/en/login', [
            'email' => $user->email, 'password' => 'password',
        ])->assertRedirect();

        $this->assertDatabaseMissing('carts', ['id' => $guest->id]);
        $items = $mine->items()->get();
        $this->assertCount(1, $items);
        $this->assertSame(5, $items->first()->quantity, 'merged quantity is capped at stock');
    }

    public function test_guest_cart_moves_to_new_account_on_login_when_user_has_no_cart(): void
    {
        $variant = $this->buyable();
        $token = str_repeat('e', 40);
        $guest = Cart::create(['session_id' => $token]);
        $guest->items()->create(['product_variant_id' => $variant->id, 'quantity' => 2]);
        $user = User::factory()->create();

        $this->withCookie(CartService::COOKIE, $token)->post('/en/login', ['email' => $user->email, 'password' => 'password']);

        $cart = Cart::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(2, $cart->items()->first()->quantity);
    }

    public function test_header_shows_item_count(): void
    {
        $variant = $this->buyable();
        $token = str_repeat('f', 40);
        $cart = Cart::create(['session_id' => $token]);
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 3]);

        // The badge is always in the page (so Add to cart can update it) but hidden while the cart is empty.
        $this->get('/en/products')->assertSee('hidden" data-cart-count>0<', false)->assertDontSee('data-cart-count>3', false);
        $this->withCookie(CartService::COOKIE, $token)->get('/en/products')->assertSee('justify-center " data-cart-count>3<', false);
    }

    public function test_cart_flags_items_that_are_no_longer_available(): void
    {
        $variant = $this->buyable(5);
        $token = str_repeat('g', 40);
        $cart = Cart::create(['session_id' => $token]);
        $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => 4]);
        $variant->update(['stock_quantity' => 2]);

        $this->withCookie(CartService::COOKIE, $token)->get('/en/cart')->assertSee('Only 2 left in stock.');

        $variant->update(['stock_quantity' => 0]);
        $this->withCookie(CartService::COOKIE, $token)->get('/en/cart')->assertSee('No longer available');
    }

    public function test_add_to_cart_in_the_background_returns_the_new_count(): void
    {
        $variant = $this->buyable(3);

        $first = $this->postJson('/en/cart', ['product_variant_id' => $variant->id, 'quantity' => 2])
            ->assertOk()
            ->assertJson(['message' => __('Added to cart.'), 'count' => 2])
            ->assertCookie(CartService::COOKIE);

        // Over the stock: refused with the reason, count unchanged.
        $this->withCredentials()->withCookie(CartService::COOKIE, $first->getCookie(CartService::COOKIE)->getValue())->postJson('/en/cart', ['product_variant_id' => $variant->id, 'quantity' => 2])
            ->assertStatus(422)
            ->assertJsonPath('count', 2);
        $this->assertSame(2, Cart::firstOrFail()->items()->sum('quantity'));
    }

    public function test_pages_mark_add_to_cart_forms_for_background_posting(): void
    {
        $variant = $this->buyable();

        $this->get('/en/products/'.$variant->product->slug)->assertOk()
            ->assertSee('data-cart-add', false)
            ->assertSee('data-cart-count', false);
    }

    public function test_deleted_products_and_variations_do_not_break_the_cart(): void
    {
        foreach (['product', 'variation'] as $deleted) {
            $variant = $this->variant($this->product("Gone {$deleted}"), ['stock_quantity' => 5, 'sku' => "GONE-{$deleted}"]);
            $token = str_pad($deleted, 40, 'x');
            $item = Cart::create(['session_id' => $token])->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);
            $deleted === 'product' ? $variant->product->delete() : $variant->delete();

            $this->withCookie(CartService::COOKIE, $token)->get('/en/cart')->assertOk()
                ->assertSee("Gone {$deleted}")->assertSee('No longer available. Please remove it.');
            $this->withCookie(CartService::COOKIE, $token)->get('/en/checkout')->assertRedirect('/en/cart');

            $this->withCookie(CartService::COOKIE, $token)->delete("/en/cart/{$item->id}")->assertRedirect();
            $this->withCookie(CartService::COOKIE, $token)->get('/en/cart')->assertOk()->assertDontSee("Gone {$deleted}");
        }
    }
}
