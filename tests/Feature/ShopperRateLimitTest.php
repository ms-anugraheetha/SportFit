<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Admin\AdminTestCase;

/**
 * Limits on the cart, checkout and every public form count per shopper, not per IP: Kuwaiti mobile networks put many customers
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

    /** Every public form, with what one shopper may send per minute. An empty form still counts. */
    private const FORMS = [
        '/en/register' => 10, '/en/forgot-password' => 6, '/en/reset-password' => 10,
        '/en/track-order' => 10, '/en/contact' => 5,
    ];

    public function test_each_form_has_its_own_limit_per_shopper(): void
    {
        $first = Str::random(40);
        foreach (self::FORMS as $form => $limit) {
            // Using up the earlier forms does not touch this one.
            for ($i = 0; $i < $limit; $i++) {
                $this->asGuest($first)->post($form, [])->assertStatus(302);
            }
            $this->asGuest($first)->post($form, [])->assertStatus(429);

            // Another customer on the same mobile network carries on.
            $this->asGuest(Str::random(40))->post($form, [])->assertStatus(302);
        }
    }

    public function test_each_form_still_has_a_ceiling_per_ip(): void
    {
        foreach (['register', 'password-email', 'password-reset', 'track-order', 'contact'] as $name) {
            config(["sportfit.rate_limits.{$name}.per_ip" => 4]);
        }
        foreach (array_keys(self::FORMS) as $form) {
            for ($i = 0; $i < 4; $i++) {
                $this->asGuest(Str::random(40))->post($form, [])->assertStatus(302);
            }
            $this->asGuest(Str::random(40))->post($form, [])->assertStatus(429);
        }
    }

    public function test_guessing_the_email_of_one_order_is_limited_across_browsers(): void
    {
        $guess = fn (string $number) => $this->asGuest(Str::random(40))
            ->post('/en/track-order', ['order_number' => $number, 'email' => Str::random(8).'@example.com']);

        for ($i = 0; $i < 10; $i++) {
            $guess('SF-1001')->assertStatus(302);
        }
        $guess(' sf-1001 ')->assertStatus(429);
        $guess('SF-1002')->assertStatus(302);
    }
}
