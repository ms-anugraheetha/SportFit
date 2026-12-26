<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Area;
use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use App\Services\AddressService;
use App\Services\CartService;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Admin\AdminTestCase;

class SavedAddressTest extends AdminTestCase
{
    private function area(array $extra = []): Area
    {
        return Area::create($extra + ['governorate' => 'Hawalli', 'name' => 'Salmiya'.uniqid(), 'fee_minor' => 1500, 'is_active' => true]);
    }

    private function form(Area $area, array $extra = []): array
    {
        return $extra + [
            'label' => 'Home', 'full_name' => 'Fatima Ali', 'phone' => '+965 5551 2345', 'area_id' => $area->id,
            'block' => '4', 'street' => 'Street 12', 'building' => 'House 7', 'landmark' => '',
        ];
    }

    private function save(User $user, Area $area, array $extra = [], bool $default = false): Address
    {
        return app(AddressService::class)->create($user, $this->form($area, $extra + ['phone' => '55512345', 'landmark' => null]), $extra['label'] ?? 'Home', $default);
    }

    private function fillCart(array $owner)
    {
        $variant = $this->variant($this->product('Bench'.uniqid()), ['stock_quantity' => 10, 'sku' => 'A-'.uniqid()]);
        Cart::firstOrCreate($owner)->items()->create(['product_variant_id' => $variant->id, 'quantity' => 1]);
    }

    private function checkoutData(Area $area, array $extra = []): array
    {
        return $extra + ['idempotency_key' => 'key-'.uniqid(), 'email' => 'fatima@example.com', 'payment_method' => 'cod'] + $this->form($area);
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get('/en/account/addresses')->assertRedirect('/en/login');
        $this->post('/en/account/addresses', $this->form($this->area()))->assertRedirect('/en/login');
        $this->assertSame(0, Address::count());
    }

    public function test_customer_adds_edits_and_lists_addresses(): void
    {
        $user = User::factory()->create();
        $area = $this->area();

        $this->actingAs($user)->get('/en/account/addresses')->assertOk()->assertSee('You have no saved addresses yet.');
        $this->get('/en/account/addresses/new')->assertOk()->assertSee('Add address');
        $this->post('/en/account/addresses', $this->form($area))->assertRedirect('/en/account/addresses');

        $address = $user->addresses()->sole();
        $this->assertSame('55512345', $address->phone);
        $this->assertTrue($address->is_default, 'the first address becomes the default');

        $this->get("/en/account/addresses/{$address->id}/edit")->assertOk()->assertSee('House 7');
        $this->put("/en/account/addresses/{$address->id}", $this->form($area, ['label' => 'Work', 'building' => 'Tower 3']))->assertRedirect('/en/account/addresses');
        $this->assertTrue($address->fresh()->is_default);

        $this->get('/en/account/addresses')->assertSee('Work')->assertSee('Tower 3')->assertDontSee('House 7');
        $this->get('/ar/account/addresses')->assertOk()->assertSee('dir="rtl"', false)->assertSee('عناويني');
        $this->get('/en/profile')->assertOk()->assertSee('Tower 3');
    }

    public function test_same_checks_as_checkout(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/en/account/addresses', $this->form($this->area(), ['phone' => '123', 'street' => '<b>', 'full_name' => '']))
            ->assertSessionHasErrors(['phone', 'street', 'full_name']);
        $this->post('/en/account/addresses', $this->form($this->area(['is_active' => false])))->assertSessionHasErrors('area_id');
        $this->assertSame(0, Address::count());
    }

    public function test_there_is_always_exactly_one_default(): void
    {
        $user = User::factory()->create();
        $area = $this->area();
        $first = $this->save($user, $area);
        $second = $this->save($user, $area, ['building' => 'B']);
        $third = $this->save($user, $area, ['building' => 'C']);
        $this->assertSame([$first->id], $user->addresses()->where('is_default', true)->pluck('id')->all());

        $this->actingAs($user)->patch("/en/account/addresses/{$second->id}/default")->assertRedirect('/en/account/addresses');
        $this->assertSame([$second->id], $user->addresses()->where('is_default', true)->pluck('id')->all());

        $this->delete("/en/account/addresses/{$second->id}")->assertRedirect('/en/account/addresses');
        $this->assertNull(Address::withTrashed()->find($second->id));
        $this->assertSame([$third->id], $user->addresses()->where('is_default', true)->pluck('id')->all());
    }

    public function test_customers_cannot_reach_each_others_addresses(): void
    {
        $area = $this->area();
        $address = $this->save(User::factory()->create(), $area, ['building' => 'Private House']);

        $this->actingAs(User::factory()->create());
        $this->get("/en/account/addresses/{$address->id}/edit")->assertNotFound();
        $this->put("/en/account/addresses/{$address->id}", $this->form($area))->assertNotFound();
        $this->patch("/en/account/addresses/{$address->id}/default")->assertNotFound();
        $this->delete("/en/account/addresses/{$address->id}")->assertNotFound();
        $this->get('/en/account/addresses')->assertDontSee('Private House');
        $this->assertSame('Private House', $address->fresh()->address_line_2);
    }

    public function test_limit_is_enforced(): void
    {
        config(['sportfit.max_saved_addresses' => 2]);
        $user = User::factory()->create();
        $area = $this->area();
        $this->save($user, $area);
        $this->save($user, $area, ['building' => 'B']);

        $this->actingAs($user)->get('/en/account/addresses')->assertDontSee(route('addresses.create', ['locale' => 'en']), false);
        $this->get('/en/account/addresses/new')->assertRedirect('/en/account/addresses');
        $this->post('/en/account/addresses', $this->form($area, ['building' => 'C']))->assertSessionHas('error');
        $this->assertSame(2, $user->addresses()->count());
    }

    public function test_checkout_offers_saved_addresses_with_the_default_filled_in(): void
    {
        $user = User::factory()->create();
        $area = $this->area();
        $this->save($user, $area, ['building' => 'Home 1']);
        $this->save($user, $area, ['label' => 'Gym', 'building' => 'Gym 2'], true);
        $this->fillCart(['user_id' => $user->id]);

        $this->actingAs($user)->get('/en/checkout')->assertOk()
            ->assertSee('Deliver to')->assertSee('Home 1')->assertSee('Gym')
            ->assertSee('name="building" required maxlength="255" autocomplete="address-line2" value="Gym 2"', false)
            ->assertSee('name="save_address"', false);
    }

    public function test_guest_checkout_is_unchanged(): void
    {
        Mail::fake();
        $token = str_repeat('c', 40);
        $this->fillCart(['session_id' => $token]);

        $this->withCookie(CartService::COOKIE, $token)->get('/en/checkout')->assertOk()
            ->assertDontSee('Deliver to')->assertDontSee('name="save_address"', false);

        $this->withCookie(CartService::COOKIE, $token)->post('/en/checkout', $this->checkoutData($this->area(), ['save_address' => '1']));
        $this->assertSame(1, Order::count());
        $this->assertSame(0, Address::count());
    }

    public function test_address_typed_at_checkout_is_saved_once_and_only_when_asked(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $area = $this->area();
        $this->actingAs($user);

        $this->fillCart(['user_id' => $user->id]);
        $this->post('/en/checkout', $this->checkoutData($area));
        $this->assertSame(0, Address::count());

        $this->fillCart(['user_id' => $user->id]);
        $data = $this->checkoutData($area, ['save_address' => '1', 'address_label' => 'Gym']);
        $this->post('/en/checkout', $data);
        $address = $user->addresses()->sole();
        $this->assertSame('Gym', $address->address_type);

        // A repeated submit after deleting it must not bring it back; ordering again must not duplicate it.
        $address->forceDelete();
        $this->post('/en/checkout', $data);
        $this->assertSame(0, Address::count());
        foreach ([1, 2] as $ignored) {
            $this->fillCart(['user_id' => $user->id]);
            $this->post('/en/checkout', $this->checkoutData($area, ['save_address' => '1']));
        }
        $this->assertSame(1, Address::count());
        $this->assertSame(4, Order::count());
    }

    public function test_a_guest_who_signs_up_at_checkout_can_save_the_address_and_reuse_it(): void
    {
        $area = $this->area();
        $token = str_repeat('g', 40);
        $this->fillCart(['session_id' => $token]);
        $this->withCookie(CartService::COOKIE, $token);

        $this->get('/en/checkout/start')->assertOk()->assertSee('Create an account');
        $this->get('/en/checkout/start?then=register')->assertRedirect('/en/register');
        $this->post('/en/register', [
            'first_name' => 'Sara', 'last_name' => 'Ali', 'email' => 'sara@example.com',
            'password' => 'training-day-7', 'password_confirmation' => 'training-day-7',
        ])->assertRedirect('/en/checkout');

        // The new, still unverified customer is not blocked and keeps the cart.
        $this->get('/en/checkout')->assertOk()->assertSee('Save this address to my account');
        $this->post('/en/checkout', $this->checkoutData($area, ['save_address' => '1']))->assertSessionHasNoErrors();
        $this->assertSame(1, Order::count());
        $user = User::firstWhere('email', 'sara@example.com');
        $this->assertSame($user->id, Order::sole()->user_id);
        $this->assertSame(1, $user->addresses()->count());

        $this->fillCart(['user_id' => $user->id]);
        $this->get('/en/checkout/start')->assertRedirect('/en/checkout');
        $this->get('/en/checkout')->assertOk()->assertSee('Deliver to');
    }

    public function test_past_orders_keep_their_address(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $area = $this->area();
        $this->fillCart(['user_id' => $user->id]);
        $this->actingAs($user)->post('/en/checkout', $this->checkoutData($area, ['save_address' => '1']));

        $address = $user->addresses()->sole();
        $this->put("/en/account/addresses/{$address->id}", $this->form($area, ['building' => 'Changed']));
        $this->delete("/en/account/addresses/{$address->id}");

        $this->assertSame('House 7', Order::sole()->shipping_address_line_2);
    }

    public function test_disabled_or_deleted_area_keeps_the_address_but_needs_a_new_area(): void
    {
        $user = User::factory()->create();
        $area = $this->area(['name' => 'Closed Area']);
        $address = $this->save($user, $area);
        $this->fillCart(['user_id' => $user->id]);
        $this->actingAs($user);

        $area->update(['is_active' => false]);
        $this->assertNull($address->fresh()->formValues()['area_id']);
        $this->get('/en/account/addresses')->assertOk()->assertSee('Closed Area')->assertSee('We do not deliver to this area at the moment.');
        $this->get('/en/checkout')->assertOk()->assertSee('We do not deliver to this area at the moment.');
        $this->post('/en/checkout', $this->checkoutData($area))->assertSessionHasErrors('area_id');

        $area->delete();
        $this->get('/en/account/addresses')->assertOk()->assertSee('Closed Area');
    }

    public function test_deleting_the_account_removes_saved_addresses(): void
    {
        $user = User::factory()->create();
        $this->save($user, $this->area());

        $this->actingAs($user)->delete('/en/profile', ['password' => 'password']);
        $this->assertSame(0, Address::withTrashed()->count());
    }

    public function test_views_use_logical_directions_only(): void
    {
        $files = [...glob(resource_path('views/addresses/*.blade.php')), resource_path('views/components/saved-address.blade.php'), resource_path('views/checkout/_saved_addresses.blade.php')];
        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression('/\b(?:ml|mr|pl|pr|left|right|text-left|text-right)-/', file_get_contents($file), $file);
        }
    }
}
