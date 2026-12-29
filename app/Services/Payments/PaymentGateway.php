<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * What the shop needs from a payment provider. A new provider = one class implementing this,
 * registered in PaymentManager. Amounts are whole fils; the driver converts to the provider's format.
 */
interface PaymentGateway
{
    public function name(): string;

    /** Start a hosted payment for the order and return where to send the customer. */
    public function createSession(Order $order, Payment $payment, string $returnUrl): GatewaySession;

    /** Verify the signature and translate a webhook call. Null when it is not genuine. */
    public function parseWebhook(Request $request): ?GatewayEvent;

    /**
     * Ask the provider for the current state of a payment (used to reconcile missed webhooks).
     * The provider's own numbers are in $payment->sessions: one row per attempt, newest first, number in
     * `gateway_transaction_id`. Check every attempt, because a customer can pay on an older payment page.
     */
    public function fetchStatus(Payment $payment): ?GatewayEvent;
}
