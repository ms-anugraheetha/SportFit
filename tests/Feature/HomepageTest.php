<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\HeroBanner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Admin\AdminTestCase;

class HomepageTest extends AdminTestCase
{
    public function test_homepage_renders_in_both_languages_without_data(): void
    {
        $this->get('/en')->assertOk()->assertSee('Shop now');
        $this->get('/ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('تسوق الآن');
    }

    public function test_shelves_show_flagged_visible_products_only(): void
    {
        $featured = $this->product('Treadmill');
        $featured->update(['featured' => true]);
        $hidden = $this->product('Hidden Bike');
        $hidden->update(['featured' => true, 'is_hidden' => true]);
        $plain = $this->product('Plain Bench');

        $this->get('/en')->assertSee('Featured')->assertSee('Treadmill')->assertDontSee('Hidden Bike')->assertDontSee('Plain Bench');
        $this->get('/en')->assertDontSee('New Arrivals');
    }

    public function test_categories_are_listed_and_link_to_the_filtered_listing(): void
    {
        $this->category('Cardio');

        $this->get('/en')->assertSee('Cardio')->assertSee('category=cardio', false);
    }

    public function test_active_banner_text_is_localised_with_fallback(): void
    {
        HeroBanner::create(['title' => 'Big Sale', 'title_ar' => 'تخفيضات كبيرة', 'subtitle' => 'English only', 'is_active' => true]);

        $this->get('/en')->assertSee('Big Sale');
        $this->get('/ar')->assertSee('تخفيضات كبيرة')->assertSee('English only');
    }

    public function test_inactive_banner_is_not_shown(): void
    {
        HeroBanner::create(['title' => 'Old Offer', 'is_active' => false]);

        $this->get('/en')->assertDontSee('Old Offer');
    }

    public function test_owner_can_manage_banners_and_others_cannot(): void
    {
        Storage::fake('public');
        config(['sportfit.images.disk' => 'public']);

        $this->actingAs($this->staff(Role::ProductManager))->get('/admin/banners')->assertForbidden();

        $owner = $this->staff(Role::Owner);
        $this->actingAs($owner)->post('/admin/banners', [
            'title' => 'Summer', 'title_ar' => 'صيف', 'button_url' => '/products', 'is_active' => 1,
            'desktop_image' => UploadedFile::fake()->image('hero.jpg', 800, 300),
        ])->assertRedirect('/admin/banners');

        $banner = HeroBanner::firstOrFail();
        Storage::disk('public')->assertExists($banner->desktop_image);
        $this->get('/en')->assertSee('Summer');

        $this->actingAs($owner)->delete("/admin/banners/{$banner->id}");
        Storage::disk('public')->assertMissing($banner->desktop_image);
    }

    public function test_banner_link_must_be_a_path_or_http_url(): void
    {
        $this->actingAs($this->staff(Role::Owner))->post('/admin/banners', [
            'title' => 'X', 'button_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('button_url');
    }

    public function test_product_page_shows_variation_picker_and_related_products(): void
    {
        $category = $this->category();
        $product = $this->product('Dumbbell', $category);
        $this->variant($product, ['sku' => 'D1', 'price_minor' => 9500]);
        $this->variant($product, ['sku' => 'D2', 'price_minor' => 17500]);
        $this->product('Kettlebell', $category);

        $this->get('/en/products/dumbbell')->assertOk()->assertSee('Related products')->assertSee('Kettlebell')->assertSee('KWD 9.500');
    }
}
