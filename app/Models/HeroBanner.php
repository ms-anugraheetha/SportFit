<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HeroBanner extends Model
{
    use HasFactory, HasLocalizedAttributes;

    protected $fillable = [
        'desktop_image', 'mobile_image', 'title', 'title_ar', 'subtitle', 'subtitle_ar',
        'button_text', 'button_text_ar', 'button_url', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function getDesktopUrlAttribute(): ?string
    {
        return $this->desktop_image ? Storage::disk(config('sportfit.images.disk'))->url($this->desktop_image) : null;
    }

    public function getMobileUrlAttribute(): ?string
    {
        return $this->mobile_image ? Storage::disk(config('sportfit.images.disk'))->url($this->mobile_image) : null;
    }
}
