<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, SoftDeletes, HasLocalizedAttributes;

    protected $fillable = [
        'category_id', 'brand_id', 'name', 'name_ar', 'slug', 'short_description', 'short_description_ar',
        'description', 'description_ar', 'dispatch_time', 'image_alt', 'is_available',
        'is_hidden', 'featured', 'best_seller', 'new_arrival', 'meta_title', 'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'average_rating' => 'decimal:2',
            'is_available' => 'boolean',
            'is_hidden' => 'boolean',
            'featured' => 'boolean',
            'best_seller' => 'boolean',
            'new_arrival' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** The main image: the one marked primary, otherwise the first. */
    public function getPrimaryImageAttribute(): ?ProductImage
    {
        return $this->images->firstWhere('is_primary', true) ?? $this->images->first();
    }

    /** True when at least one active variation has stock. */
    public function getInStockAttribute(): bool
    {
        return $this->variants->contains(fn ($variant) => $variant->is_active && $variant->available_quantity > 0);
    }

    /** No variation can be bought right now (also true for a product with no variations). */
    public function scopeOutOfStock($query)
    {
        return $query->whereDoesntHave('variants', fn ($v) => $v->whereRaw('stock_quantity - reserved_quantity > 0'));
    }

    /** Still buyable, but at least one variation is at or below its low-stock threshold. */
    public function scopeLowStock($query)
    {
        return $query->whereHas('variants', fn ($v) => $v->whereRaw('stock_quantity - reserved_quantity > 0')->whereRaw('stock_quantity - reserved_quantity <= low_stock_threshold'));
    }

    public function specs(): HasMany
    {
        return $this->hasMany(ProductSpec::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Adds reviews_avg_rating and reviews_count (approved reviews only) for cards and pages. */
    public function scopeWithRatings($query)
    {
        $approved = fn ($q) => $q->where('status', 'approved');

        return $query->withAvg(['reviews as reviews_avg_rating' => $approved], 'rating')
            ->withCount(['reviews as reviews_count' => $approved]);
    }
}
