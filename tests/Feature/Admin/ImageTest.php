<?php

namespace Tests\Feature\Admin;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['sportfit.images.disk' => 'public']);
    }

    private function upload($user, $product, int $count = 1)
    {
        $files = [];
        for ($i = 0; $i < $count; $i++) {
            $files[] = UploadedFile::fake()->image("photo{$i}.jpg", 200, 200);
        }

        return $this->actingAs($user)->post("/admin/products/{$product->id}/images", ['images' => $files]);
    }

    public function test_first_upload_becomes_the_main_image(): void
    {
        $user = $this->staff();
        $product = $this->product();

        $this->upload($user, $product, 2)->assertRedirect();

        $images = $product->images()->get();
        $this->assertCount(2, $images);
        $this->assertTrue($images[0]->is_primary);
        $this->assertFalse($images[1]->is_primary);
        Storage::disk('public')->assertExists($images[0]->image);
    }

    public function test_limit_per_product_is_enforced(): void
    {
        $user = $this->staff();
        $product = $this->product();

        $this->upload($user, $product, 8)->assertRedirect();
        $this->upload($user, $product, 1)->assertSessionHasErrors('images');

        $this->assertSame(8, $product->images()->count());
    }

    public function test_non_images_are_rejected(): void
    {
        $product = $this->product();

        $this->actingAs($this->staff())->post("/admin/products/{$product->id}/images", [
            'images' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors('images.0');
    }

    public function test_deleting_the_main_image_promotes_the_next_and_removes_the_file(): void
    {
        $user = $this->staff();
        $product = $this->product();
        $this->upload($user, $product, 2);
        [$first, $second] = $product->images()->get()->all();

        $this->actingAs($user)->delete("/admin/products/{$product->id}/images/{$first->id}");

        Storage::disk('public')->assertMissing($first->image);
        $this->assertTrue($second->fresh()->is_primary);
    }

    public function test_main_image_can_be_changed(): void
    {
        $user = $this->staff();
        $product = $this->product();
        $this->upload($user, $product, 2);
        [$first, $second] = $product->images()->get()->all();

        $this->actingAs($user)->patch("/admin/products/{$product->id}/images/{$second->id}/primary");

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
    }

    public function test_images_can_be_reordered(): void
    {
        $user = $this->staff();
        $product = $this->product();
        $this->upload($user, $product, 3);
        [$a, $b, $c] = $product->images()->get()->all();

        $this->actingAs($user)->patch("/admin/products/{$product->id}/images/{$c->id}/move", ['direction' => 'up']);

        $this->assertSame([$a->id, $c->id, $b->id], $product->images()->pluck('id')->all());
    }
}
