<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Admin\AdminTestCase;

/**
 * Add-to-cart and checkout limits count per shopper, not per IP: Kuwaiti mobile networks put many customers
 * behind one IP. All test requests share one IP (127.0.0.1), which is exactly the shared-network case.
 */
class ShopperRateLimitTest extends AdminTestCase
{
    private ProductVariant $item;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'sportfit.rate_limits.add-to-cart' => ['per_shopper' => 3, 'per_ip' => 8],
            'sportfit.rate_limits.checkout' => ['per_shopper' => 2, 'per_ip' => 5],
        ]);
        $this->item = $this->variant($this->product('Bench'), ['stock_quantity' => 1000]);
    }

    /** One guest browser: a fixed session cookie, as a real browser sends. */
    private function asGuest(string $sessionId): static
    {
        return $this->withCookie(config('session.cookie'), $sessionId);
    }

    private function addToCart(): TestResponse
    {
        return $this->post('/en/cart', ['product_variant_id' => $this->item->id, 'quantity' => 1]);
    }

    public function test_one_customer_is_still_limited(): void
    {
        $customer = User::factory()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($customer)->addToCart()->assertRedirect();
        }
        $this->actingAs($customer)->addToCart()->assertStatus(429);
    }

    public function test_shoppers_sharing_an_ip_do_not_block_each_other(): void
    {
        $first = Str::random(40);
        for ($i = 0; $i < 3; $i++) {
            $this->asGuest($first)->addToCart()->assertRedirect();
        }
        $this->asGuest($first)->addToCart()->assertStatus(429);

        // Another guest and a logged-in customer on the same IP carry on.
        $this->asGuest(Str::random(40))->addToCart()->assertRedirect();
        $this->actingAs(User::factory()->create())->addToCart()->assertRedirect();
    }

    public function test_the_per_ip_ceiling_still_stops_cookieless_bots(): void
    {
        // A bot that drops cookies gets a new session each time, so only the IP ceiling (8 here) catches it.
        for ($i = 0; $i < 8; $i++) {
            $this->asGuest(Str::random(40))->addToCart()->assertRedirect();
        }
        $this->asGuest(Str::random(40))->addToCart()->assertStatus(429);
    }

    public function test_checkout_is_limited_per_shopper_too(): void
    {
        $first = Str::random(40);
        $this->asGuest($first)->post('/en/checkout', [])->assertStatus(302);
        $this->asGuest($first)->post('/en/checkout', [])->assertStatus(302);
        $this->asGuest($first)->post('/en/checkout', [])->assertStatus(429);

        $this->asGuest(Str::random(40))->post('/en/checkout', [])->assertStatus(302);
    }
}
