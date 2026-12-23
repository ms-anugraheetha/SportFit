<?php

namespace Tests\Feature;

use App\Models\Category;
use Tests\TestCase;

/** Categories without an uploaded photo show a bundled picture: a stock photo when there is one, else a drawing. */
class CategoryPlaceholderImageTest extends TestCase
{
    public function test_slug_with_a_bundled_photo_uses_it(): void
    {
        foreach (['cardio', 'strength', 'free-weights', 'accessories'] as $slug) {
            $category = new Category(['slug' => $slug]);

            $this->assertStringEndsWith("/images/categories/{$slug}.webp", $category->display_image_url);
            $this->assertTrue($category->display_image_is_photo);
        }
    }

    public function test_slug_with_only_a_drawing_uses_it_and_unknown_slug_the_default(): void
    {
        $this->assertStringEndsWith('/images/categories/home-gym.svg', (new Category(['slug' => 'home-gym']))->display_image_url);
        $this->assertFalse((new Category(['slug' => 'home-gym']))->display_image_is_photo);
        $this->assertStringEndsWith('/images/categories/default.svg', (new Category(['slug' => 'something-new']))->display_image_url);
        $this->assertStringEndsWith('/images/categories/default.svg', (new Category())->display_image_url);
        $this->assertFalse((new Category())->display_image_is_photo);
    }

    public function test_an_uploaded_image_wins(): void
    {
        $category = new Category(['slug' => 'cardio', 'image' => 'categories/x.jpg']);

        $this->assertStringContainsString('categories/x.jpg', $category->display_image_url);
        $this->assertTrue($category->display_image_is_photo);
    }

    public function test_bundled_pictures_exist(): void
    {
        foreach (['default', 'cardio', 'strength', 'free-weights', 'accessories', 'functional-training', 'home-gym', 'commercial'] as $name) {
            $this->assertFileExists(public_path("images/categories/{$name}.svg"));
        }
        foreach (['cardio', 'strength', 'free-weights', 'accessories'] as $name) {
            $this->assertFileExists(public_path("images/categories/{$name}.webp"));
        }
    }
}
