<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

/** What search engines and link previews are told about a page. Used by the store layout and SecurityHeaders. */
class Seo
{
    /** The only pages search engines may list. Everything else (cart, checkout, account, orders, admin...) is private. */
    private const PUBLIC_ROUTES = ['home', 'products.index', 'products.show', 'enquiries.create', 'pages.show'];

    public static function isPublic(Request $request): bool
    {
        $name = $request->route()?->getName();

        return in_array($name, self::PUBLIC_ROUTES, true)
            && ! ($name === 'products.index' && filled($request->query('search')));
    }

    /**
     * The main address of this page in every language. Filters, sorting and tracking codes are left out, so the
     * many versions of one list count as one page. Null for private pages.
     *
     * @return array<string, string>|null locale => address
     */
    public static function addresses(Request $request): ?array
    {
        if (! self::isPublic($request)) {
            return null;
        }

        $route = $request->route();
        $query = [];
        if ($route->getName() === 'products.index') {
            $category = $request->query('category');
            $page = (int) $request->query('page');
            $query = array_filter([
                'category' => is_string($category) ? Category::storefrontFind($category)?->slug : null,
                'page' => $page > 1 ? $page : null,
            ]);
        }

        return collect(config('sportfit.locales'))
            ->mapWithKeys(fn ($locale) => [$locale => route($route->getName(), ['locale' => $locale] + $route->parameters() + $query)])
            ->all();
    }

    /** Product data in Google's format, as JSON that is safe inside a script tag. Null when nothing can be bought. */
    public static function productJson(Product $product, string $url): ?string
    {
        $variants = $product->variants->where('is_active', true);
        if ($variants->isEmpty()) {
            return null;
        }

        $low = (int) $variants->min('price_minor');
        $high = (int) $variants->max('price_minor');
        $single = $variants->count() === 1;

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->localized('name'),
            'description' => self::text($product->localized('short_description') ?: $product->localized('description'), 5000),
            'image' => collect([$product->primary_image])->merge($product->images)->filter()
                ->map(fn ($image) => url($image->url))->unique()->values()->all(),
            'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->localized('name')] : null,
            'sku' => $single ? $variants->first()->sku : null,
            'offers' => array_filter([
                '@type' => $single ? 'Offer' : 'AggregateOffer',
                'price' => $single ? Money::toInput($low) : null,
                'lowPrice' => $single ? null : Money::toInput($low),
                'highPrice' => $single ? null : Money::toInput($high),
                'offerCount' => $single ? null : $variants->count(),
                'priceCurrency' => config('sportfit.currency.code'),
                'availability' => 'https://schema.org/'.($product->in_stock ? 'InStock' : 'OutOfStock'),
                'url' => $url,
            ]),
            'aggregateRating' => $product->reviews_count > 0 ? [
                '@type' => 'AggregateRating',
                'ratingValue' => round((float) $product->reviews_avg_rating, 1),
                'reviewCount' => (int) $product->reviews_count,
            ] : null,
        ];

        // The HEX flags keep a "</script>" typed into a product name from ending the script tag.
        return json_encode(array_filter($data), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /** One line of plain text, shortened. */
    public static function text(?string $text, int $limit = 300): ?string
    {
        return str($text ?? '')->squish()->limit($limit)->value() ?: null;
    }
}
