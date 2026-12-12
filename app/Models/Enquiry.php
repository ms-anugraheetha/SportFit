<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enquiry extends Model
{
    protected $fillable = ['type', 'name', 'phone', 'company', 'email', 'message', 'product_id', 'locale'];

    public const STATUSES = ['new', 'contacted', 'closed'];

    public const TYPES = ['general', 'callback', 'quote'];

    /** Staff-facing label (the admin panel and emails are English). */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'callback' => 'Callback request',
            'quote' => 'Quote request',
            default => 'Enquiry',
        };
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
