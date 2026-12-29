<?php

namespace App\Services\Payments;

/** Where to send the customer to pay, and the provider's own number for this payment attempt (saved for later lookups). */
final class GatewaySession
{
    public function __construct(public readonly string $url, public readonly string $reference)
    {
    }
}
