<?php

namespace App\Services\Payments;

use App\Models\Setting;

/** Picks the configured gateway and says how customers can pay now. */
class PaymentManager
{
    public function gateway(): ?PaymentGateway
    {
        $name = config('sportfit.payments.gateway');

        return match (true) {
            $name === 'fake' && ! app()->isProduction() => app(FakeGateway::class),
            default => null,
        };
    }

    public function enabled(): bool
    {
        return $this->gateway() !== null;
    }

    /**
     * How customers can pay now: 'cod' (the Owner's switch) and 'online' (a gateway is connected).
     * Empty means the shop cannot take orders. Cash on delivery is never brought back on its own.
     *
     * @return list<string>
     */
    public function methods(): array
    {
        return array_keys(array_filter([
            'cod' => Setting::cashOnDeliveryEnabled(),
            'online' => $this->enabled(),
        ]));
    }
}
