<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Support\StorefrontCache;
use Illuminate\Http\Response;

/** /sitemap.xml and /robots.txt for search engines. */
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        // Rebuilt at most once an hour, and at once after any admin save.
        $xml = StorefrontCache::remember('sitemap', StorefrontCache::LONG_SECONDS, fn () => $this->build());

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Disallow:'];

        // A staging copy stays crawlable, so search engines can read its "do not list" header, but has no sitemap line.
        if (config('sportfit.search_indexing')) {
            array_push($lines, '', 'Sitemap: '.route('sitemap'));
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function build(): string
    {
        $products = Product::where('is_hidden', false)->where('is_available', true)
            ->orderBy('id')->get(['id', 'slug', 'category_id', 'updated_at']);
        $used = $products->pluck('category_id')->flip();

        $pages = [['home', []], ['products.index', []], ['enquiries.create', []]];

        foreach (Category::storefrontList() as $category) {
            // Subcategories in this list always have products; a main category may still be empty.
            if ($used->has($category->id) || $category->children->isNotEmpty()) {
                $pages[] = ['products.index', ['category' => $category->slug]];
            }
            foreach ($category->children as $child) {
                $pages[] = ['products.index', ['category' => $child->slug]];
            }
        }
        foreach ($products as $product) {
            $pages[] = ['products.show', ['slug' => $product->slug], $product->updated_at];
        }
        foreach (Page::published()->whereIn('slug', array_keys(Page::SLUGS))->orderBy('id')->get() as $page) {
            $pages[] = ['pages.show', ['slug' => $page->slug], $page->updated_at];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($pages as $entry) {
            [$route, $parameters] = $entry;
            $changed = $entry[2] ?? null;
            foreach (config('sportfit.locales') as $locale) {
                $xml .= '<url><loc>'.e(route($route, ['locale' => $locale] + $parameters)).'</loc>'
                    .($changed ? '<lastmod>'.$changed->toAtomString().'</lastmod>' : '')."</url>\n";
            }
        }

        return $xml."</urlset>\n";
    }
}
