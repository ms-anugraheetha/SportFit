<?php

namespace Tests\Feature;

use App\Models\HeroBanner;
use Tests\Feature\Admin\AdminTestCase;

/** The built-in stock hero clip (public/videos/hero*.mp4) (no controls: the owner asked for no play/pause button). */
class HeroStockVideoTest extends AdminTestCase
{
    public function test_stock_files_are_in_the_repo_and_stay_small(): void
    {
        foreach (['videos/hero.mp4' => 1500, 'videos/hero-mobile.mp4' => 800, 'images/hero/hero-video-poster.webp' => 60, 'images/hero/hero-video-poster-mobile.webp' => 60] as $path => $maxKb) {
            $this->assertFileExists(public_path($path));
            $this->assertLessThan($maxKb * 1024, filesize(public_path($path)), "$path is larger than $maxKb KB");
        }
    }

    public function test_homepage_without_banners_plays_the_stock_clip_over_its_poster(): void
    {
        config(['sportfit.hero_video_enabled' => true]);

        $html = $this->get('/en')->assertOk()->getContent();

        $this->assertStringContainsString('data-src="'.asset('videos/hero.mp4').'?v=', $html);
        $this->assertStringContainsString('data-src-mobile="'.asset('videos/hero-mobile.mp4').'?v=', $html);
        $this->assertStringContainsString('preload="none"', $html);
        $this->assertStringContainsString('hero-video-poster.webp', $html);
        $this->assertStringContainsString('hero-video-poster-mobile.webp', $html);
        $this->assertStringNotContainsString('Pause video', $html);
        $this->assertStringNotContainsString('Pause slideshow', $html);
    }

    public function test_a_text_only_banner_keeps_its_words_over_the_stock_clip(): void
    {
        config(['sportfit.hero_video_enabled' => true]);
        HeroBanner::create(['title' => 'Train at home like a pro', 'is_active' => true, 'sort_order' => 0]);

        $html = $this->get('/en')->assertOk()->assertSee('Train at home like a pro')->getContent();

        $this->assertStringContainsString('data-src="'.asset('videos/hero.mp4').'?v=', $html);
        $this->assertStringContainsString('hero-video-poster.webp', $html);
    }

    public function test_switching_video_off_shows_the_stock_picture_only(): void
    {
        config(['sportfit.hero_video_enabled' => false]);

        $html = $this->get('/en')->assertOk()->getContent();

        $this->assertStringNotContainsString('<video', $html);
        $this->assertStringContainsString('gym-hero.webp', $html);
    }

    public function test_an_active_banner_replaces_the_stock_clip(): void
    {
        config(['sportfit.hero_video_enabled' => true]);
        HeroBanner::create(['title' => 'Own picture', 'is_active' => true, 'sort_order' => 1, 'desktop_image' => 'banners/a.jpg']);

        $html = $this->get('/en')->assertOk()->assertSee('Own picture')->getContent();

        $this->assertStringNotContainsString('videos/hero.mp4', $html);
        $this->assertStringNotContainsString('<video', $html);
    }
}
