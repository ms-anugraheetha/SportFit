<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Review;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ReviewTest extends OrderTestCase
{
    private function submit($product, array $extra = [])
    {
        return $this->post('/en/products/'.$product->slug.'/reviews', $extra + [
            'reviewer_name' => 'Sara', 'reviewer_email' => 'sara@example.com', 'rating' => 5, 'review' => 'Great bench, very sturdy.',
        ]);
    }

    public function test_a_review_waits_for_approval_and_is_hidden_until_then(): void
    {
        $product = $this->product('Sturdy Bench');
        $this->variant($product, ['sku' => 'SB-1']);

        $this->submit($product)->assertSessionHas('success');

        $review = Review::firstOrFail();
        $this->assertSame('pending', $review->status);
        $this->get('/en/products/'.$product->slug)->assertOk()->assertDontSee('Great bench, very sturdy.');

        $this->actingAs($this->staff(Role::OrderStaff))->post("/admin/reviews/{$review->id}/approve");
        $this->get('/en/products/'.$product->slug)->assertSee('Great bench, very sturdy.');
    }

    public function test_photos_are_stored_and_limited(): void
    {
        Storage::fake('public');
        $product = $this->product('Photo Bench');
        $this->variant($product, ['sku' => 'PB-1']);

        $this->submit($product, ['images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')]]);
        $this->assertSame(2, Review::firstOrFail()->images()->count());

        $this->submit($product, ['images' => array_fill(0, 4, UploadedFile::fake()->image('c.jpg'))])->assertSessionHasErrors('images');
        $this->submit($product, ['images' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('images.0');
    }

    public function test_validation(): void
    {
        $product = $this->product('Bad Bench');
        $this->variant($product, ['sku' => 'BB-1']);

        $this->submit($product, ['rating' => 9])->assertSessionHasErrors('rating');
        $this->submit($product, ['review' => ''])->assertSessionHasErrors('review');
        $this->submit($product, ['reviewer_email' => 'nope'])->assertSessionHasErrors('reviewer_email');
        $this->assertSame(0, Review::count());
    }

    public function test_verified_buyer_needs_a_delivered_order_with_that_product(): void
    {
        [$order, $variant] = $this->placeOrder('sara@example.com');
        $product = $variant->product;
        $staff = $this->staff(Role::OrderStaff);

        // Order only placed, not delivered: not verified.
        $this->submit($product);
        $first = Review::firstOrFail();
        $this->assertFalse($first->verified_purchase);

        // Delivered after the review was written: the badge is decided at approval.
        $this->actingAs($staff)->post("/admin/orders/{$order->id}/status", ['status' => 'delivered']);
        $this->actingAs($staff)->post("/admin/reviews/{$first->id}/approve");
        $this->assertTrue($first->fresh()->verified_purchase);
        $this->get('/en/products/'.$product->slug)->assertSee('Verified Buyer');

        // Someone else's email is never verified.
        $this->submit($product, ['reviewer_email' => 'stranger@example.com']);
        $stranger = Review::latest('id')->first();
        $this->actingAs($staff)->post("/admin/reviews/{$stranger->id}/approve");
        $this->assertFalse($stranger->fresh()->verified_purchase);
    }

    public function test_rejected_reviews_are_not_shown_and_moderation_is_staff_only(): void
    {
        $product = $this->product('Hidden Bench');
        $this->variant($product, ['sku' => 'HB-1']);
        $this->submit($product, ['review' => 'Spam spam spam spam']);
        $review = Review::firstOrFail();

        $this->actingAs($this->staff(Role::ProductManager))->get('/admin/reviews')->assertForbidden();
        $this->actingAs($this->staff(Role::ProductManager))->post("/admin/reviews/{$review->id}/approve")->assertForbidden();

        $this->actingAs($this->staff(Role::OrderStaff))->post("/admin/reviews/{$review->id}/reject");
        $this->get('/en/products/'.$product->slug)->assertDontSee('Spam spam spam spam');
        $this->assertSame('rejected', $review->fresh()->status);
    }

    public function test_average_rating_shows_on_product_page_and_card(): void
    {
        $product = $this->product('Rated Bench');
        $this->variant($product, ['sku' => 'RB-1']);
        foreach ([5, 4] as $rating) {
            Review::create(['product_id' => $product->id, 'reviewer_name' => 'X', 'rating' => $rating, 'review' => 'ok ok ok', 'status' => 'approved']);
        }
        Review::create(['product_id' => $product->id, 'reviewer_name' => 'Y', 'rating' => 1, 'review' => 'pending one', 'status' => 'pending']);

        $this->get('/en/products/'.$product->slug)->assertSee('4.5')->assertSee('2 reviews');
        $this->get('/en/products')->assertSee('★ 4.5')->assertSee('(2)');
    }

    public function test_deleting_a_review_removes_its_photos(): void
    {
        Storage::fake('public');
        $product = $this->product('Del Bench');
        $this->variant($product, ['sku' => 'DB-1']);
        $this->submit($product, ['images' => [UploadedFile::fake()->image('a.jpg')]]);
        $review = Review::firstOrFail();
        $path = $review->images()->first()->image;
        Storage::disk('public')->assertExists($path);

        $this->actingAs($this->staff(Role::OrderStaff))->delete("/admin/reviews/{$review->id}");

        Storage::disk('public')->assertMissing($path);
        $this->assertSame(0, Review::count());
    }

    public function test_the_thank_you_shows_in_the_reviews_section_not_as_a_pop_up(): void
    {
        $product = $this->product('Thanks Bench');
        $this->variant($product, ['sku' => 'TB-1']);

        $this->from('/en/products/'.$product->slug)->submit($product)
            ->assertRedirect('/en/products/'.$product->slug.'#reviews')
            ->assertSessionHas('review_sent', true);

        $html = $this->withSession(['success' => 'Thank you! Your review will appear once it has been approved.', 'review_sent' => true])
            ->get('/en/products/'.$product->slug)->assertOk()->getContent();
        $this->assertStringContainsString('Thank you! Your review will appear', $html);
        $this->assertSame(1, substr_count($html, 'Thank you! Your review will appear'), 'shown once, in the reviews section, not as a pop-up');
    }
}
