<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Area;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A customer's saved addresses. Every change locks the customer's row, so two tabs or a double click
 * can never pass the limit or leave two defaults.
 */
class AddressService
{
    public function limit(): int
    {
        return (int) config('sportfit.max_saved_addresses');
    }

    public function canAdd(User $user): bool
    {
        return $user->addresses()->count() < $this->limit();
    }

    /**
     * Save a new address. The first one becomes the default. Returns the existing address when the customer
     * already has the same one, and null when they are at the limit.
     *
     * @param  array  $data  validated fields named as in the form (App\Support\DeliveryAddress), phone as 8 digits
     */
    public function create(User $user, array $data, ?string $label = null, bool $default = false): ?Address
    {
        return $this->locked($user, function () use ($user, $data, $label, $default) {
            $columns = $this->columns($data);

            $address = $user->addresses()->where($columns)->first();
            if (! $address) {
                if (! $this->canAdd($user)) {
                    return null;
                }

                $first = ! $user->addresses()->exists();
                $address = $user->addresses()->create([...$columns, 'address_type' => $label ?: null, 'is_default' => false]);
                $default = $default || $first;
            }

            if ($default) {
                $this->setDefault($user, $address);
            }

            return $address;
        });
    }

    public function update(Address $address, array $data, ?string $label, bool $default = false): void
    {
        $this->locked($address->user, function () use ($address, $data, $label, $default) {
            $address->update([...$this->columns($data), 'address_type' => $label ?: null]);

            if ($default) {
                $this->setDefault($address->user, $address);
            }
        });
    }

    public function makeDefault(Address $address): void
    {
        $this->locked($address->user, fn () => $this->setDefault($address->user, $address));
    }

    /** Really removes the row (it is personal data and no order points to it). The newest one left becomes the default. */
    public function delete(Address $address): void
    {
        $user = $address->user;

        $this->locked($user, function () use ($user, $address) {
            $address->forceDelete();

            if (! $user->addresses()->where('is_default', true)->exists() && $next = $user->addresses()->latest('id')->first()) {
                $this->setDefault($user, $next);
            }
        });
    }

    private function setDefault(User $user, Address $address): void
    {
        $user->addresses()->whereKeyNot($address->id)->where('is_default', true)->update(['is_default' => false]);
        $address->update(['is_default' => true]);
    }

    private function columns(array $data): array
    {
        $area = Area::findOrFail($data['area_id']);

        return [
            'full_name' => $data['full_name'],
            'phone' => $data['phone'],
            'area_id' => $area->id,
            'block' => $data['block'],
            'address_line_1' => $data['street'],
            'address_line_2' => $data['building'],
            'landmark' => $data['landmark'] ?? null,
            'city' => $area->name,
            'state' => $area->governorate,
            'country' => 'Kuwait',
        ];
    }

    private function locked(User $user, callable $work): mixed
    {
        return DB::transaction(function () use ($user, $work) {
            User::whereKey($user->id)->lockForUpdate()->first();

            return $work();
        });
    }
}
