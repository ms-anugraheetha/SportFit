<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An attribute such as Size, Colour or Weight. */
class ProductAttribute extends Model
{
    use HasLocalizedAttributes;

    protected $fillable = ['name', 'name_ar', 'sort_order'];

    public function values(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class)->orderBy('sort_order')->orderBy('id');
    }
}
