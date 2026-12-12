<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'image', 'alt_text', 'sort_order', 'is_primary',
    ];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk(config('sportfit.images.disk'))->url($this->image);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}