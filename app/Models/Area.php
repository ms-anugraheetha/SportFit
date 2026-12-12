<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    use HasLocalizedAttributes;

    protected $fillable = ['governorate', 'governorate_ar', 'name', 'name_ar', 'fee_minor', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['fee_minor' => 'integer', 'is_active' => 'boolean'];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
