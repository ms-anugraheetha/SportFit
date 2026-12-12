<?php

namespace Tests\Feature;

use Tests\Feature\Admin\AdminTestCase;

class StorefrontCatalogueTest extends AdminTestCase
{
    public function test_hidden_and_unavailable_products_are_not_listed(): void
    {
        $this->product('Visible Bench');
        $hidden = $this->product('Secret Rack');
        $hidden->update(['is_hidden' => true]);
        $off = $this->product('Retired Bike');
        $off->update(['is_available' => false]);

        $this->get('/en/products')->assertSee('Visible Bench')->assertDontSee('Secret Rack')->assertDontSee('Retired Bike');
        $this->get('/en/products/secret-rack')->assertNotFound();
    }

    public function test_arabic_pages_use_arabic_text_with_english_fallback(): void
    {
        $category = $this->category();
        $with = $this->product('Bench', $category);
        $with->update(['name_ar' => 'مقعد']);
        $this->product('Rack', $category);

        $this->get('/ar/products')->assertSee('مقعد')->assertSee('Rack');
        $this->get('/en/products')->assertSee('Bench')->assertDontSee('مقعد');
    }

    public function test_out_of_stock_products_are_labelled(): void
    {
        $product = $this->product('Bench');
        $this->variant($product, ['stock_quantity' => 0]);

        $this->get('/en/products')->assertSee('Out of Stock');
    }

    public function test_variant_labels_show_on_the_product_page(): void
    {
        $product = $this->product('Dumbbell');
        $attribute = \App\Models\ProductAttribute::create(['name' => 'Weight']);
        $value = $attribute->values()->create(['value' => '10 kg']);
        $this->variant($product)->attributeValues()->sync([$value->id]);

        $this->get('/en/products/dumbbell')->assertSee('10 kg')->assertSee('KWD 12.500');
    }
}
