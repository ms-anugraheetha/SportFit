<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Review;
use App\Support\StorefrontCache;
use Tests\Feature\Admin\AdminTestCase;

class SearchEngineTest extends AdminTestCase
{
    private function productData(string $url): ?array
    {
        $html = $this->get($url)->assertOk()->getContent();

        return preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m)
            ? json_decode($m[1], true, flags: JSON_THROW_ON_ERROR) : null;
    }

    public function test_sitemap_lists_visible_pages_in_both_languages_only(): void
    {
        $cardio = $this->category('Cardio');
        $this->category('Empty');
        $this->product('Treadmill', $cardio);
        $this->product('Secret', $cardio)->update(['is_hidden' => true]);
        $this->product('Old', $cardio)->delete();
        foreach (['delivery' => 'published', 'warranty' => 'draft'] as $slug => $status) {
            Page::updateOrCreate(['slug' => $slug], ['title' => $slug, 'content' => 'x', 'status' => $status]);
        }
        StorefrontCache::flush();

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertCookieMissing(config('session.cookie'));
        $urls = [];
        foreach (simplexml_load_string($response->getContent())->url as $entry) {
            $urls[] = (string) $entry->loc;
        }

        foreach (['', '/products', '/contact', '/products?category=cardio', '/products/treadmill', '/pages/delivery'] as $path) {
            $this->assertContains(url('/en'.$path), $urls);
            $this->assertContains(url('/ar'.$path), $urls);
        }
        $this->assertCount(12, $urls);
    }

    public function test_robots_file_points_to_the_sitemap_except_on_staging(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'))->assertDontSee('Disallow: /');

        config(['sportfit.search_indexing' => false]);
        $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap')->assertDontSee('Disallow: /');
    }

    public function test_public_pages_name_their_main_address_and_other_language(): void
    {
        $this->variant($this->product('Treadmill'));

        $this->get('/ar/products/treadmill?utm_source=x')->assertOk()->assertHeaderMissing('X-Robots-Tag')
            ->assertSee('<link rel="canonical" href="'.url('/ar/products/treadmill').'">', false)
            ->assertSee('hreflang="en" href="'.url('/en/products/treadmill').'"', false)
            ->assertSee('hreflang="ar" href="'.url('/ar/products/treadmill').'"', false)
            ->assertSee('hreflang="x-default" href="'.url('/en/products/treadmill').'"', false);
    }

    public function test_filtered_and_sorted_lists_point_to_the_plain_category(): void
    {
        $this->product('Treadmill');

        $this->get('/en/products?category=cardio&sort=price_asc&min_price=1&availability=in_stock')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/en/products').'?category=cardio">', false);
        $this->get('/en/products?category=unknown&sort=name_asc')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/en/products').'">', false);
        $this->get('/en/products?page=2')->assertSee('<link rel="canonical" href="'.url('/en/products').'?page=2">', false);
    }

    public function test_private_pages_and_search_results_are_kept_out(): void
    {
        foreach (['/en/cart', '/en/login', '/ar/register', '/en/track-order', '/en/products?search=bike', '/en/nothing-here'] as $path) {
            $this->get($path)->assertHeader('X-Robots-Tag', 'noindex')->assertDontSee('rel="canonical"', false);
        }
        $this->get('/en/products/gone')->assertNotFound()->assertDontSee('rel="canonical"', false);
        $this->actingAs($this->staff())->get('/admin')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_product_data_has_price_stock_and_approved_ratings(): void
    {
        $product = $this->product('Treadmill');
        $variant = $this->variant($product, ['sku' => 'TM-1', 'price_minor' => 1250500]);
        foreach (['approved' => 5, 'pending' => 1] as $status => $rating) {
            $review = new Review;
            $review->forceFill(['product_id' => $product->id, 'rating' => $rating, 'status' => $status, 'reviewer_name' => 'A', 'reviewer_email' => 'a@example.com', 'review' => 'ok'])->save();
        }

        $data = $this->productData('/en/products/treadmill');
        $this->assertSame('TM-1', $data['sku']);
        $this->assertSame(['@type' => 'Offer', 'price' => '1250.500', 'priceCurrency' => 'KWD', 'availability' => 'https://schema.org/InStock', 'url' => url('/en/products/treadmill')], $data['offers']);
        $this->assertSame(1, $data['aggregateRating']['reviewCount']);
        $this->assertEquals(5, $data['aggregateRating']['ratingValue']);

        $variant->update(['stock_quantity' => 0]);
        $this->variant($product, ['sku' => 'TM-2', 'price_minor' => 2000000, 'stock_quantity' => 0]);
        $offers = $this->productData('/en/products/treadmill')['offers'];
        $this->assertSame(['1250.500', '2000.000', 'https://schema.org/OutOfStock'], [$offers['lowPrice'], $offers['highPrice'], $offers['availability']]);
    }

    public function test_product_data_cannot_break_out_of_its_script_tag(): void
    {
        $product = $this->product('Treadmill');
        $product->update(['name' => 'Bad</script><script>alert(1)</script>']);
        $this->variant($product);

        $this->get('/en/products/treadmill')->assertDontSee('<script>alert(1)', false);
        $this->assertSame('Bad</script><script>alert(1)</script>', $this->productData('/en/products/treadmill')['name']);
    }

    public function test_product_with_nothing_to_buy_has_no_product_data(): void
    {
        $this->product('Treadmill');

        $this->assertNull($this->productData('/en/products/treadmill'));
    }

    public function test_support_page_uses_its_search_description_in_english_only(): void
    {
        Page::updateOrCreate(['slug' => 'delivery'], ['title' => 'Delivery', 'title_ar' => 'التوصيل', 'content' => 'English text', 'content_ar' => 'نص عربي',
            'status' => 'published', 'meta_title' => 'Fast delivery', 'meta_description' => 'We deliver across Kuwait.']);

        $this->get('/en/pages/delivery')->assertSee('<title>Fast delivery', false)->assertSee('<meta name="description" content="We deliver across Kuwait.">', false);
        $this->get('/ar/pages/delivery')->assertSee('<title>التوصيل', false)->assertSee('<meta name="description" content="نص عربي">', false);
    }

    public function test_shared_links_have_a_preview(): void
    {
        $this->get('/en')->assertSee('<meta property="og:image" content="'.asset('images/share.jpg').'">', false)
            ->assertSee('Shop fitness equipment in Kuwait');
        $this->assertFileExists(public_path('images/share.jpg'));

        $product = $this->product('Treadmill');
        $product->images()->create(['image' => 'products/1/a.jpg', 'is_primary' => true]);
        $this->assertMatchesRegularExpression('~og:image" content="https?://[^"]+products/1/a\.jpg"~', $this->get('/en/products/treadmill')->getContent());
    }
}
