<?php

namespace App\Services\Payments;

/** Where to send the customer to pay. */
final class GatewaySession
{
    public function __construct(public readonly string $url, public readonly string $reference)
    {
    }
}
