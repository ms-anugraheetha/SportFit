<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A value of an attribute, such as "10 kg" or "Black". */
class ProductAttributeValue extends Model
{
    use HasLocalizedAttributes;

    protected $fillable = ['product_attribute_id', 'value', 'value_ar', 'sort_order'];

    public function attribute(): BelongsTo
    {
        return $this->belongsTo(ProductAttribute::class, 'product_attribute_id');
    }

    public function variants(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductVariant::class,
            'product_variant_attribute_values',
            'product_attribute_value_id',
            'product_variant_id'
        );
    }
}
