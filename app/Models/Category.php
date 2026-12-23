<?php

namespace App\Models;

use App\Support\StorefrontCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory, SoftDeletes, HasLocalizedAttributes;

    protected $fillable = [
        'parent_id', 'name', 'name_ar', 'slug', 'description', 'description_ar', 'image', 'status', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['status' => 'boolean'];
    }

    /**
     * Storefront menu: active main categories in order, each with `children` set to its active
     * subcategories that hold at least one visible product (empty ones stay admin-only).
     * Cached; any admin save flushes it.
     */
    public static function storefrontList(): Collection
    {
        return StorefrontCache::remember('categories', StorefrontCache::LONG_SECONDS, function () {
            $visible = fn ($q) => $q->where('is_hidden', false)->where('is_available', true);

            return static::topLevel()->where('status', true)->ordered()
                ->with(['children' => fn ($q) => $q->where('status', true)->ordered()
                    ->whereHas('products', $visible)])
                ->get();
        });
    }

    /** Finds a storefront category (main or sub) by slug in the cached menu. */
    public static function storefrontFind(?string $slug): ?self
    {
        if (blank($slug)) {
            return null;
        }

        foreach (static::storefrontList() as $category) {
            if ($category->slug === $slug) {
                return $category;
            }
            if ($child = $category->children->firstWhere('slug', $slug)) {
                return $child->setRelation('parent', $category);
            }
        }

        return null;
    }

    /** Main categories with their subcategories, in order: for admin lists and selects. */
    public static function tree(): Collection
    {
        return static::topLevel()->ordered()->with(['children' => fn ($q) => $q->ordered()])->get();
    }

    public function scopeTopLevel(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function isSubcategory(): bool
    {
        return $this->parent_id !== null;
    }

    /** The main category: itself for a main category, its parent for a subcategory. */
    public function root(): self
    {
        return $this->isSubcategory() && $this->parent ? $this->parent : $this;
    }

    /** "Cardio > Treadmills" for admin screens; just the name for a main category. */
    public function getFullNameAttribute(): string
    {
        return $this->isSubcategory() && $this->parent
            ? $this->parent->name.' > '.$this->name
            : (string) $this->name;
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image
            ? \Illuminate\Support\Facades\Storage::disk(config('sportfit.images.disk'))->url($this->image)
            : null;
    }

    /**
     * Image for the storefront cards: the uploaded photo, else a bundled stock photo
     * (public/images/categories/<slug>.webp), else a bundled drawing (<slug>.svg, then default.svg).
     */
    public function getDisplayImageUrlAttribute(): string
    {
        if ($this->image_url) {
            return $this->image_url;
        }

        return asset('images/categories/'.$this->bundledImageFile());
    }

    /** True when the card shows a photograph (uploaded or bundled), so the label sits on a dark fade. */
    public function getDisplayImageIsPhotoAttribute(): bool
    {
        return $this->image_url !== null || ! str_ends_with($this->bundledImageFile(), '.svg');
    }

    private function bundledImageFile(): string
    {
        foreach (['webp', 'svg'] as $extension) {
            if ($this->slug && is_file(public_path("images/categories/{$this->slug}.{$extension}"))) {
                return "{$this->slug}.{$extension}";
            }
        }

        return 'default.svg';
    }
}
