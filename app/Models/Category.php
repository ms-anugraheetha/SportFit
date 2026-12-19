<?php

namespace App\Models;

use App\Support\StorefrontCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory, SoftDeletes, HasLocalizedAttributes;

    protected $fillable = [
        'name', 'name_ar', 'slug', 'description', 'description_ar', 'image', 'status', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    /** Active categories in storefront order (homepage, filters). Cached; admin saves flush it. */
    public static function storefrontList()
    {
        return StorefrontCache::remember('categories', StorefrontCache::LONG_SECONDS,
            fn () => static::where('status', true)->orderBy('sort_order')->orderBy('name')->get());
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image
            ? \Illuminate\Support\Facades\Storage::disk(config('sportfit.images.disk'))->url($this->image)
            : null;
    }

    /**
     * Image for the storefront cards: the uploaded photo, or a bundled temporary picture
     * (public/images/categories/<slug>.svg, else default.svg) until one is uploaded.
     */
    public function getDisplayImageUrlAttribute(): string
    {
        if ($this->image_url) {
            return $this->image_url;
        }

        $name = $this->slug && is_file(public_path("images/categories/{$this->slug}.svg")) ? $this->slug : 'default';

        return asset("images/categories/{$name}.svg");
    }
}
