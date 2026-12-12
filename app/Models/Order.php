<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory, SoftDeletes;

    /** Status, stock and payment fields are changed by services only, never mass-assigned from a request. */
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'subtotal_minor' => 'integer',
            'shipping_fee_minor' => 'integer',
            'total_minor' => 'integer',
            'gift_order' => 'boolean',
            'order_status' => OrderStatus::class,
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'hold_expires_at' => 'datetime',
        ];
    }

    /**
     * Orders that count as sales: Confirmed, Processing, Shipped, Delivered.
     * Excluded: Cancelled and Pending Payment (online orders not yet paid). Cash-on-delivery orders count from
     * Confirmed, i.e. when placed, even though the cash is collected later.
     */
    public function scopeCounted($query)
    {
        return $query->whereIn('orders.order_status', [
            OrderStatus::Confirmed->value, OrderStatus::Processing->value,
            OrderStatus::Shipped->value, OrderStatus::Delivered->value,
        ]);
    }

    /** Placed in [from, to) (pass UTC times). */
    public function scopePlacedBetween($query, $from, $to)
    {
        return $query->where('orders.created_at', '>=', $from)->where('orders.created_at', '<', $to);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Address lines as one block for emails and confirmation pages. */
    public function getAddressLinesAttribute(): array
    {
        return array_values(array_filter([
            $this->shipping_full_name,
            $this->shipping_phone,
            $this->shipping_block ? 'Block '.$this->shipping_block : null,
            $this->shipping_address_line_1,
            $this->shipping_address_line_2,
            $this->shipping_landmark,
            trim($this->shipping_city.', '.$this->shipping_state, ', '),
            $this->shipping_country,
        ]));
    }
}
