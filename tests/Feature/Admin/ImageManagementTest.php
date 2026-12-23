<?php

namespace Tests\Feature\Admin;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageManagementTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['sportfit.images.disk' => 'public']);
    }

    private function withImages(int $count = 3, string $name = 'Treadmill')
    {
        $product = $this->product($name);
        $files = array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg", 300, 300), range(1, $count));
        $this->actingAs($this->staff())->post("/admin/products/{$product->id}/images", ['images' => $files]);

        return [$product, $product->images()->get()->all()];
    }

    public function test_replace_keeps_position_and_main_status_and_removes_the_old_file(): void
    {
        [$product, [$main, $second]] = $this->withImages(2);

        $this->post("/admin/products/{$product->id}/images/{$main->id}/replace", [
            'image' => UploadedFile::fake()->image('new.png', 400, 400),
        ])->assertSessionHas('success', 'Image replaced.');

        $fresh = $main->fresh();
        $this->assertNotSame($main->image, $fresh->image);
        $this->assertTrue($fresh->is_primary);
        $this->assertSame($main->sort_order, $fresh->sort_order);
        Storage::disk('public')->assertMissing($main->image);
        Storage::disk('public')->assertExists($fresh->image);
        Storage::disk('public')->assertExists($second->image);
    }

    public function test_replace_refuses_non_images_and_keeps_the_current_file(): void
    {
        [$product, [$main]] = $this->withImages(1);

        $this->post("/admin/products/{$product->id}/images/{$main->id}/replace", [
            'image' => UploadedFile::fake()->create('virus.php', 5, 'text/x-php'),
        ])->assertSessionHasErrors('image');

        $this->assertSame($main->image, $main->fresh()->image);
        Storage::disk('public')->assertExists($main->image);
    }

    public function test_huge_pictures_and_oversized_files_are_refused(): void
    {
        $product = $this->product();
        $this->actingAs($this->staff());

        $this->post("/admin/products/{$product->id}/images", ['images' => [UploadedFile::fake()->image('wide.jpg', 6100, 10)]])
            ->assertSessionHasErrors('images.0');
        $this->post("/admin/products/{$product->id}/images", ['images' => [UploadedFile::fake()->image('heavy.jpg', 100, 100)->size(3000)]])
            ->assertSessionHasErrors('images.0');
        $this->assertSame(0, $product->images()->count());
    }

    public function test_drag_and_drop_order_is_saved_in_one_request(): void
    {
        [$product, [$a, $b, $c]] = $this->withImages(3);

        $this->patchJson("/admin/products/{$product->id}/images-order", ['ids' => [$c->id, $a->id, $b->id]])
            ->assertOk()->assertJson(['message' => 'Order saved.']);

        $this->assertSame([$c->id, $a->id, $b->id], $product->images()->pluck('id')->all());
    }

    public function test_order_must_list_exactly_this_products_images(): void
    {
        [$product, [$a, $b, $c]] = $this->withImages(3);
        [, [$other]] = $this->withImages(1, 'Bike');

        $this->patchJson("/admin/products/{$product->id}/images-order", ['ids' => [$a->id, $b->id]])->assertStatus(422);
        $this->patchJson("/admin/products/{$product->id}/images-order", ['ids' => [$a->id, $b->id, $other->id]])->assertStatus(422);
        $this->patchJson("/admin/products/{$product->id}/images-order", ['ids' => [$a->id, $a->id, $b->id]])->assertStatus(422);

        $this->assertSame([$a->id, $b->id, $c->id], $product->images()->pluck('id')->all());
    }

    public function test_alt_text_can_be_edited_and_defaults_to_the_product_name(): void
    {
        [$product, [$image]] = $this->withImages(1);

        $this->patch("/admin/products/{$product->id}/images/{$image->id}", ['alt_text' => 'Treadmill folded'])->assertSessionHas('success');
        $this->assertSame('Treadmill folded', $image->fresh()->alt_text);

        $this->patch("/admin/products/{$product->id}/images/{$image->id}", ['alt_text' => ''])->assertSessionHas('success');
        $this->assertSame('Treadmill', $image->fresh()->alt_text);
    }

    public function test_images_of_another_product_cannot_be_changed(): void
    {
        [, [$image]] = $this->withImages(1);
        $other = $this->product('Bike');

        $this->post("/admin/products/{$other->id}/images/{$image->id}/replace", ['image' => UploadedFile::fake()->image('x.jpg')])->assertNotFound();
        $this->patch("/admin/products/{$other->id}/images/{$image->id}", ['alt_text' => 'x'])->assertNotFound();
    }

    public function test_edit_page_lists_images_with_drag_handles_and_menus(): void
    {
        [$product] = $this->withImages(2);

        $this->get("/admin/products/{$product->id}/edit")->assertOk()
            ->assertSee('imageSorter', false)
            ->assertSee('Replace picture')
            ->assertSee('Make main image')
            ->assertSee('Main image');
    }
}
