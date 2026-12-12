<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CategoryImageTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['sportfit.images.disk' => 'public']);
    }

    public function test_image_is_uploaded_replaced_and_removed(): void
    {
        $user = $this->staff();

        $this->actingAs($user)->post('/admin/categories', [
            'name' => 'Cardio', 'status' => 1, 'image' => UploadedFile::fake()->image('cardio.jpg', 600, 450),
        ])->assertRedirect('/admin/categories');

        $category = Category::firstOrFail();
        Storage::disk('public')->assertExists($category->image);
        $first = $category->image;

        $this->actingAs($user)->put("/admin/categories/{$category->id}", [
            'name' => 'Cardio', 'status' => 1, 'image' => UploadedFile::fake()->image('new.png', 600, 450),
        ])->assertRedirect('/admin/categories');

        $category->refresh();
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($category->image);
        $second = $category->image;

        $this->actingAs($user)->put("/admin/categories/{$category->id}", ['name' => 'Cardio', 'status' => 1])->assertRedirect();
        $this->assertSame($second, $category->fresh()->image, 'saving without a file keeps the image');

        $this->actingAs($user)->put("/admin/categories/{$category->id}", ['name' => 'Cardio', 'status' => 1, 'remove_image' => 1])->assertRedirect();
        $this->assertNull($category->fresh()->image);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_only_images_up_to_the_size_limit_are_accepted(): void
    {
        $user = $this->staff();

        $this->actingAs($user)->post('/admin/categories', ['name' => 'A', 'image' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('image');
        $this->actingAs($user)->post('/admin/categories', ['name' => 'B', 'image' => UploadedFile::fake()->image('big.jpg')->size(3000)])
            ->assertSessionHasErrors('image');
        $this->assertSame(0, Category::count());
    }

    public function test_homepage_card_uses_the_image_when_there_is_one(): void
    {
        $category = $this->category('Cardio');
        $category->update(['image' => 'categories/cardio.jpg']);

        $this->get('/en')->assertSee(Storage::disk('public')->url('categories/cardio.jpg'), false);
    }
}
