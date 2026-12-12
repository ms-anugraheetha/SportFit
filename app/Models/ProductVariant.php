<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductVariant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id', 'price_minor', 'stock_quantity',
        'low_stock_threshold', 'sku', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_minor' => 'integer',
            'stock_quantity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductAttributeValue::class,
            'product_variant_attribute_values',
            'product_variant_id',
            'product_attribute_value_id'
        );
    }

    /** Readable name such as "10 kg / Black", from its attribute values. */
    public function getLabelAttribute(): string
    {
        $label = $this->attributeValues
            ->sortBy('product_attribute_id')
            ->map(fn ($value) => $value->localized('value'))
            ->join(' / ');

        return $label !== '' ? $label : ($this->sku ?: __('Standard'));
    }

    /** What can still be bought: on-hand stock minus units reserved by open orders. */
    public function getAvailableQuantityAttribute(): int
    {
        return max(0, (int) $this->stock_quantity - (int) $this->reserved_quantity);
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->available_quantity > 0 && $this->available_quantity <= (int) $this->low_stock_threshold;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}