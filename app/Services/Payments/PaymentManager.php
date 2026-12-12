<?php

namespace App\Services\Payments;

/** Picks the configured gateway. No gateway = cash on delivery only. */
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
}
