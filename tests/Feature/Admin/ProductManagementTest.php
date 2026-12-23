<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Product;

class ProductManagementTest extends AdminTestCase
{
    public function test_overview_page_shows_details_variations_and_arabic_text(): void
    {
        $product = $this->product('Treadmill');
        $product->update(['name_ar' => 'جهاز مشي', 'meta_title' => 'Best treadmill']);
        $this->variant($product, ['sku' => 'TRD-1', 'stock_quantity' => 7]);

        $this->actingAs($this->staff())->get("/admin/products/{$product->id}")
            ->assertOk()
            ->assertSee('TRD-1')
            ->assertSee('جهاز مشي')
            ->assertSee('dir="rtl"', false)
            ->assertSee('Best treadmill');
    }

    public function test_list_filters_by_status(): void
    {
        $live = $this->product('Live one');
        $hidden = $this->product('Hidden one');
        $hidden->update(['is_hidden' => true]);
        $off = $this->product('Off one');
        $off->update(['is_available' => false]);
        $gone = $this->product('Gone one');
        $gone->delete();
        $this->actingAs($this->staff());

        $this->get('/admin/products?status=live')->assertSee('Live one')->assertDontSee('Hidden one')->assertDontSee('Gone one');
        $this->get('/admin/products?status=hidden')->assertSee('Hidden one')->assertDontSee('Live one');
        $this->get('/admin/products?status=unavailable')->assertSee('Off one')->assertDontSee('Live one');
        $this->get('/admin/products?status=deleted')->assertSee('Gone one')->assertSee('Restore')->assertDontSee('Live one');
        $this->get('/admin/products')->assertDontSee('Gone one');
    }

    public function test_quick_visibility_switches(): void
    {
        $product = $this->product();
        $this->actingAs($this->staff());

        $this->patch("/admin/products/{$product->id}/visibility", ['field' => 'is_hidden', 'value' => 1])->assertSessionHas('success');
        $this->assertTrue($product->fresh()->is_hidden);

        $this->patch("/admin/products/{$product->id}/visibility", ['field' => 'is_available', 'value' => 0]);
        $this->assertFalse($product->fresh()->is_available);

        $this->patch("/admin/products/{$product->id}/visibility", ['field' => 'featured', 'value' => 1])->assertSessionHasErrors('field');
    }

    public function test_bulk_actions_apply_to_ticked_products_only(): void
    {
        $a = $this->product('Alpha');
        $b = $this->product('Beta');
        $c = $this->product('Gamma');
        $this->actingAs($this->staff());

        $this->post('/admin/products/bulk', ['action' => 'hide', 'ids' => [$a->id, $b->id]])->assertSessionHas('success', '2 products hidden from the store.');
        $this->assertTrue($a->fresh()->is_hidden);
        $this->assertTrue($b->fresh()->is_hidden);
        $this->assertFalse($c->fresh()->is_hidden);

        $this->post('/admin/products/bulk', ['action' => 'unavailable', 'ids' => [$c->id]]);
        $this->assertFalse($c->fresh()->is_available);

        $this->post('/admin/products/bulk', ['action' => 'delete', 'ids' => [$a->id, $c->id]]);
        $this->assertSoftDeleted($a);
        $this->assertSoftDeleted($c);
        $this->assertNotSoftDeleted($b);

        $this->post('/admin/products/bulk', ['action' => 'restore', 'ids' => [$a->id]]);
        $this->assertNotSoftDeleted($a);

        $this->post('/admin/products/bulk', ['action' => 'show', 'ids' => []])->assertSessionHasErrors('ids');
        $this->post('/admin/products/bulk', ['action' => 'explode', 'ids' => [$b->id]])->assertSessionHasErrors('action');
    }

    public function test_deleted_product_can_be_restored_with_its_variations(): void
    {
        $product = $this->product();
        $this->variant($product, ['sku' => 'KEEP-1']);
        $this->actingAs($this->staff())->delete("/admin/products/{$product->id}");
        $this->assertSoftDeleted($product);

        $this->patch("/admin/products/{$product->id}/restore")->assertRedirect("/admin/products/{$product->id}/edit");
        $this->assertNotSoftDeleted($product);
        $this->assertSame('KEEP-1', $product->fresh()->variants()->value('sku'));
    }

    public function test_seo_fields_are_saved_and_used_on_the_english_product_page(): void
    {
        $product = $this->product('Treadmill');
        $this->variant($product);

        $this->actingAs($this->staff())->put("/admin/products/{$product->id}", [
            'category_id' => $product->category_id,
            'name' => 'Treadmill',
            'meta_title' => 'Folding treadmill for home',
            'meta_description' => 'Quiet folding treadmill.',
            'is_available' => 1,
        ])->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('Folding treadmill for home', $product->meta_title);

        $this->get('/en/products/treadmill')->assertOk()
            ->assertSee('<title>Folding treadmill for home', false)
            ->assertSee('<meta name="description" content="Quiet folding treadmill.">', false);
        $this->get('/ar/products/treadmill')->assertOk()->assertDontSee('Folding treadmill for home');
    }

    public function test_edit_page_renders_with_images_section_and_overview_link(): void
    {
        $product = $this->product();

        $this->actingAs($this->staff())->get("/admin/products/{$product->id}/edit")
            ->assertOk()
            ->assertSee('Edit: Treadmill')
            ->assertSee('Choose pictures or drop them here')
            ->assertSee('SEO title');
    }

    public function test_order_staff_cannot_use_the_new_product_actions(): void
    {
        $product = $this->product();
        $staff = $this->staff(Role::OrderStaff);

        $this->actingAs($staff)->get("/admin/products/{$product->id}")->assertForbidden();
        $this->actingAs($staff)->post('/admin/products/bulk', ['action' => 'hide', 'ids' => [$product->id]])->assertForbidden();
        $this->actingAs($staff)->patch("/admin/products/{$product->id}/visibility", ['field' => 'is_hidden', 'value' => 1])->assertForbidden();
        $this->assertFalse($product->fresh()->is_hidden);
    }
}
