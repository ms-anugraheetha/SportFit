<?php

namespace App\Services\Payments;

/** One payment outcome reported by a gateway (webhook or status lookup), in the shop's own terms. */
final class GatewayEvent
{
    public function __construct(
        /** Unique per gateway event: repeats of the same id are ignored. */
        public readonly string $id,
        /** Our reference for the payment (payments.gateway_order_id). */
        public readonly string $reference,
        /** paid | failed | pending */
        public readonly string $status,
        /** Amount in fils. A "paid" event without it is never confirmed: staff are asked to check. */
        public readonly ?int $amountMinor = null,
        public readonly ?string $gatewayPaymentId = null,
        public readonly array $raw = [],
        /** Currency of the amount, such as KWD. Needed to confirm a payment, like the amount. */
        public readonly ?string $currency = null,
    ) {
    }
}
