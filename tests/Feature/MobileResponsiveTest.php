<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\HeroBanner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Admin\AdminTestCase;

/** Markup checks for the mobile-first pass. Layout itself is checked by hand (see docs/IMPLEMENTATION_STATUS.md). */
class MobileResponsiveTest extends AdminTestCase
{
    public function test_storefront_has_mobile_shell_with_safe_area_viewport_menu_and_tab_bar(): void
    {
        $html = $this->get('/en')->assertOk()->getContent();

        $this->assertStringContainsString('viewport-fit=cover', $html);
        $this->assertStringContainsString('id="mobile-menu"', $html);
        $this->assertStringContainsString('aria-controls="mobile-menu"', $html);
        $this->assertStringContainsString('aria-label="Quick links"', $html);
        $this->assertStringContainsString('env(safe-area-inset-bottom)', $html);
    }

    public function test_checkout_and_product_pages_replace_the_tab_bar_with_their_own_sticky_bar(): void
    {
        $product = $this->product('Dumbbell');
        $this->variant($product, ['sku' => 'D1', 'price_minor' => 9500]);

        $html = $this->get('/en/products/dumbbell')->assertOk()->getContent();
        $this->assertStringNotContainsString('aria-label="Quick links"', $html);
        $this->assertStringContainsString('form="add-to-cart"', $html);
        $this->assertStringContainsString('id="add-to-cart"', $html);
    }

    public function test_rtl_pages_keep_the_same_mobile_shell(): void
    {
        $this->get('/ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('id="mobile-menu"', false);
    }

    public function test_hero_without_banners_shows_the_default_heading(): void
    {
        $html = $this->get('/en')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'class="hero-slide'));
        $this->assertStringNotContainsString('Pause slideshow', $html);
    }

    public function test_hero_shows_one_banner_only_with_video_and_poster_and_no_carousel_controls(): void
    {
        config(['sportfit.hero_video_enabled' => true]);
        HeroBanner::create(['title' => 'First', 'is_active' => true, 'sort_order' => 1, 'desktop_image' => 'banners/a.jpg', 'video' => 'banners/a.mp4']);
        HeroBanner::create(['title' => 'Second', 'is_active' => true, 'sort_order' => 2, 'desktop_image' => 'banners/b.jpg']);
        HeroBanner::create(['title' => 'Hidden', 'is_active' => false, 'sort_order' => 0]);

        $html = $this->get('/en')->assertOk()->assertSee('First')->assertDontSee('Second')->assertDontSee('Hidden')->getContent();

        $this->assertSame(1, substr_count($html, 'class="hero-slide'));
        $this->assertStringContainsString('data-src="', $html);
        $this->assertStringContainsString('poster="', $html);
        $this->assertStringContainsString(' loop', $html);
        $this->assertStringNotContainsString('Pause slideshow', $html);
    }

    public function test_owner_can_upload_replace_and_remove_a_hero_video(): void
    {
        config(['sportfit.hero_video_enabled' => true]);
        Storage::fake('public');
        config(['sportfit.images.disk' => 'public']);
        $owner = $this->staff(Role::Owner);

        $this->actingAs($owner)->post('/admin/banners', [
            'title' => 'Clip', 'is_active' => 1,
            'desktop_image' => UploadedFile::fake()->image('poster.jpg', 800, 300),
            'video' => UploadedFile::fake()->create('clip.mp4', 500, 'video/mp4'),
            'video_mobile' => UploadedFile::fake()->create('clip-small.mp4', 200, 'video/mp4'),
        ])->assertRedirect('/admin/banners');

        $banner = HeroBanner::firstOrFail();
        Storage::disk('public')->assertExists($banner->video);
        Storage::disk('public')->assertExists($banner->video_mobile);
        $old = $banner->video;

        $this->actingAs($owner)->put("/admin/banners/{$banner->id}", [
            'title' => 'Clip', 'is_active' => 1,
            'video' => UploadedFile::fake()->create('new.mp4', 300, 'video/mp4'),
        ])->assertRedirect('/admin/banners');
        $banner->refresh();
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($banner->video);

        $this->actingAs($owner)->put("/admin/banners/{$banner->id}", ['title' => 'Clip', 'is_active' => 1, 'remove_video' => 1])->assertRedirect('/admin/banners');
        $banner->refresh();
        $this->assertNull($banner->video);
        $this->assertNull($banner->video_mobile);

        $this->actingAs($owner)->delete("/admin/banners/{$banner->id}");
        Storage::disk('public')->assertMissing($banner->desktop_image);
    }

    public function test_hero_video_must_be_a_video_and_within_the_size_cap(): void
    {
        $owner = $this->staff(Role::Owner);

        $this->actingAs($owner)->post('/admin/banners', [
            'title' => 'Bad', 'video' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('video');

        $this->actingAs($owner)->post('/admin/banners', [
            'title' => 'Huge', 'video' => UploadedFile::fake()->create('big.mp4', config('sportfit.hero_video_max_kb') + 1, 'video/mp4'),
        ])->assertSessionHasErrors('video');
    }

    public function test_product_listing_has_a_filter_sheet_and_sort_control(): void
    {
        $this->product('Treadmill');

        $this->get('/en/products')->assertOk()
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('name="sort"', false)
            ->assertSee('name="min_price"', false);
    }

    public function test_admin_lists_use_stacked_cards_with_labelled_cells_on_phones(): void
    {
        $owner = $this->staff(Role::Owner);
        $this->product('Treadmill');

        foreach (['orders', 'products', 'customers', 'enquiries', 'categories', 'pages', 'attributes', 'banners'] as $list) {
            $this->actingAs($owner)->get("/admin/{$list}")->assertOk()->assertSee('table-stack', false);
        }
        $this->actingAs($owner)->get('/admin/products')->assertSee('data-label="Product"', false);
        $this->actingAs($owner)->get('/admin')->assertSee('aria-controls="admin-nav"', false);
    }

    public function test_views_use_logical_direction_classes_so_arabic_mirrors_correctly(): void
    {
        $physical = '/(?<![\w-])(?:ml|mr|pl|pr|text-left|text-right|rounded-l|rounded-r|rounded-tl|rounded-tr|border-l|border-r|float-left|float-right)(?:-[\w\[\]\.\/]+)?(?![\w-])|(?<![\w:-])(?:left|right)-[\w\[\]\.\/]+/';
        $dirs = ['components', 'products', 'cart', 'checkout', 'orders', 'wishlist', 'pages', 'enquiries'];
        $offenders = [];

        foreach ($dirs as $dir) {
            foreach (File::allFiles(resource_path("views/{$dir}")) as $file) {
                // Only class="..." text is checked, so words like "left" in copy are ignored.
                preg_match_all('/class="([^"]*)"/', $file->getContents(), $m);
                foreach ($m[1] as $classes) {
                    if (preg_match($physical, $classes, $hit)) {
                        $offenders[] = $file->getRelativePathname().': '.trim($hit[0]);
                    }
                }
            }
        }

        $this->assertSame([], $offenders, 'Use ms/me/ps/pe/start/end instead of physical left/right classes.');
    }

    public function test_hero_is_a_picture_while_video_is_switched_off(): void
    {
        config(['sportfit.hero_video_enabled' => false]);

        HeroBanner::create(['title' => 'Pic', 'is_active' => true, 'desktop_image' => 'banners/a.jpg', 'video' => 'banners/a.mp4']);

        $html = $this->get('/en')->assertOk()->getContent();
        $this->assertStringNotContainsString('<video', $html);
        $this->assertStringContainsString('banners/a.jpg', $html);

        $this->actingAs($this->staff(Role::Owner))->get('/admin/banners/create')->assertOk()->assertDontSee('name="video"', false);
    }

    public function test_default_hero_uses_the_stock_gym_image_with_a_mobile_crop(): void
    {
        config(['sportfit.hero_video_enabled' => false]);

        $this->assertFileExists(public_path('images/hero/gym-hero.webp'));
        $this->assertFileExists(public_path('images/hero/gym-hero-mobile.webp'));

        $html = $this->get('/en')->assertOk()->getContent();

        $this->assertStringContainsString('images/hero/gym-hero.webp', $html);
        $this->assertStringContainsString('images/hero/gym-hero-mobile.webp', $html);
        $this->assertStringContainsString('object-cover', $html);
        $this->assertStringContainsString('fetchpriority="high"', $html);
        $this->assertStringNotContainsString('<video', $html);
    }

    public function test_banner_with_its_own_image_replaces_the_stock_image(): void
    {
        HeroBanner::create(['title' => 'Own', 'is_active' => true, 'desktop_image' => 'banners/own.jpg']);

        $html = $this->get('/en')->assertOk()->getContent();

        $this->assertStringContainsString('banners/own.jpg', $html);
        $this->assertStringNotContainsString('gym-hero', $html);
    }
}
