<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Page;
use Database\Seeders\PagesSeeder;
use Tests\Feature\Admin\AdminTestCase;

class SupportPagesTest extends AdminTestCase
{
    public function test_seeder_creates_five_hidden_drafts(): void
    {
        $this->seed(PagesSeeder::class);
        $this->seed(PagesSeeder::class); // running it twice does not duplicate

        $this->assertSame(5, Page::count());
        $this->assertSame(0, Page::published()->count());
        $this->get('/en/pages/delivery')->assertNotFound();
        $this->get('/en')->assertDontSee('/en/pages/delivery', false);
    }

    public function test_owner_writes_and_publishes_a_page_and_customers_see_it(): void
    {
        $this->seed(PagesSeeder::class);
        $page = Page::where('slug', 'delivery')->firstOrFail();

        $this->actingAs($this->staff(Role::Owner))->put("/admin/pages/{$page->id}", [
            'title' => 'Delivery', 'title_ar' => 'التوصيل',
            'content' => "First paragraph.\n\nSecond <script>alert(1)</script> paragraph.",
            'content_ar' => 'نص عربي',
            'status' => 'published',
        ])->assertRedirect('/admin/pages');

        $en = $this->get('/en/pages/delivery')->assertOk()->assertSee('First paragraph.')->assertDontSee('<script>alert(1)</script>', false);
        $en->assertSee('&lt;script&gt;', false);
        $this->get('/ar/pages/delivery')->assertOk()->assertSee('نص عربي')->assertSee('dir="rtl"', false);
        $this->get('/en')->assertSee('/en/pages/delivery', false);
    }

    public function test_arabic_page_falls_back_to_english_text(): void
    {
        Page::create(['title' => 'Warranty', 'slug' => 'warranty', 'content' => 'English terms only.', 'status' => 'published']);

        $this->get('/ar/pages/warranty')->assertOk()->assertSee('English terms only.');
    }

    public function test_an_empty_page_cannot_be_published(): void
    {
        $this->seed(PagesSeeder::class);
        $page = Page::where('slug', 'faqs')->firstOrFail();

        $this->actingAs($this->staff(Role::Owner))->put("/admin/pages/{$page->id}", [
            'title' => 'FAQs', 'status' => 'published',
        ])->assertSessionHasErrors('status');

        $this->assertSame('draft', $page->fresh()->status);
    }

    public function test_only_the_owner_can_edit_pages(): void
    {
        $this->seed(PagesSeeder::class);
        $page = Page::firstOrFail();

        foreach ([Role::ProductManager, Role::OrderStaff] as $role) {
            $this->actingAs($this->staff($role))->get('/admin/pages')->assertForbidden();
            $this->actingAs($this->staff($role))->put("/admin/pages/{$page->id}", ['title' => 'X', 'status' => 'draft'])->assertForbidden();
        }

        $this->actingAs($this->staff(Role::Owner))->get('/admin/pages')->assertOk()->assertSee('Delivery');
    }

    public function test_unknown_page_slug_is_a_404(): void
    {
        $this->get('/en/pages/nonsense')->assertNotFound();
    }
}
