<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer's saved delivery address. Create, change and delete through AddressService, which keeps
 * exactly one default per customer. Orders copy the address, so nothing here affects past orders.
 *
 * Columns follow the orders table: address_line_1 = street, address_line_2 = building, city/state = area
 * and governorate. address_type is the customer's label (Home, Work, Gym...).
 */
class Address extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'area_id',
        'full_name',
        'phone',
        'block',
        'address_line_1',
        'address_line_2',
        'landmark',
        'city',
        'state',
        'country',
        'postal_code',
        'address_type',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** False when the shop has switched off or removed the area: the customer must choose another one. */
    public function isDeliverable(): bool
    {
        return (bool) $this->area?->is_active;
    }

    /** Values keyed like the checkout form. An area we no longer deliver to is left empty. */
    public function formValues(): array
    {
        return [
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'area_id' => $this->isDeliverable() ? $this->area_id : null,
            'block' => $this->block,
            'street' => $this->address_line_1,
            'building' => $this->address_line_2,
            'landmark' => $this->landmark,
        ];
    }

    public function streetLine(): string
    {
        return implode(app()->getLocale() === 'ar' ? '، ' : ', ', array_filter([
            __('Block').' '.$this->block, $this->address_line_1, $this->address_line_2, $this->landmark,
        ]));
    }

    public function areaLine(): string
    {
        return $this->area
            ? $this->area->localized('name').(app()->getLocale() === 'ar' ? '، ' : ', ').$this->area->localized('governorate')
            : trim($this->city.', '.$this->state, ', ');
    }
}
