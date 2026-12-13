<?php

namespace Tests\Feature;

use App\Models\Category;
use Tests\TestCase;

/** Categories without an uploaded photo show a bundled temporary picture. */
class CategoryPlaceholderImageTest extends TestCase
{
    public function test_known_slug_uses_its_own_picture_and_unknown_slug_the_default(): void
    {
        $this->assertStringEndsWith('/images/categories/cardio.svg', (new Category(['slug' => 'cardio']))->display_image_url);
        $this->assertStringEndsWith('/images/categories/default.svg', (new Category(['slug' => 'something-new']))->display_image_url);
        $this->assertStringEndsWith('/images/categories/default.svg', (new Category())->display_image_url);
    }

    public function test_an_uploaded_image_wins(): void
    {
        $category = new Category(['slug' => 'cardio', 'image' => 'categories/x.jpg']);

        $this->assertStringContainsString('categories/x.jpg', $category->display_image_url);
    }

    public function test_bundled_pictures_exist(): void
    {
        foreach (['default', 'cardio', 'strength', 'free-weights', 'accessories', 'functional-training', 'home-gym', 'commercial'] as $name) {
            $this->assertFileExists(public_path("images/categories/{$name}.svg"));
        }
    }
}
