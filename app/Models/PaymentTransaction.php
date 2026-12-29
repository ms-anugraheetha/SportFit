<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    use HasFactory;

    /** A payment page opened at the provider; its number is in gateway_transaction_id. */
    public const SESSION = 'session';

    /** A result the provider reported (webhook or status lookup). */
    public const EVENT = 'payment_event';

    public $timestamps = false; // only has created_at, no updated_at

    protected $fillable = [
        'payment_id', 'transaction_type', 'gateway_transaction_id',
        'gateway_event_id', 'amount_minor', 'response_code',
        'response_message', 'gateway_response',
    ];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}