<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use App\Support\StorefrontCache;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A maker of products, such as Axox. Optional on a product. */
class Brand extends Model
{
    use HasLocalizedAttributes;

    protected $fillable = ['name', 'name_ar', 'slug'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Brands with at least one visible product, by name: the shop's Brand filter. With category ids, only
     * brands found in those categories. Cached; any admin save or import flushes it.
     *
     * @param  array<int, int>|null  $categoryIds
     */
    public static function storefrontList(?array $categoryIds = null): Collection
    {
        $key = 'brands:'.($categoryIds === null ? 'all' : implode('-', $categoryIds));

        return StorefrontCache::remember($key, StorefrontCache::LONG_SECONDS, fn () => static::query()
            ->whereHas('products', fn ($q) => $q->where('is_hidden', false)->where('is_available', true)
                ->when($categoryIds !== null, fn ($q) => $q->whereIn('category_id', $categoryIds)))
            ->orderBy('name')->get());
    }
}
