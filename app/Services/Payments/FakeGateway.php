<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

/** Development and test driver. Never active in production (see PaymentManager). */
class FakeGateway implements PaymentGateway
{
    /** reference => ['status' => ..., 'amount_minor' => ...]; set by tests to simulate the provider. */
    public static array $statuses = [];

    public function name(): string
    {
        return 'fake';
    }

    public function createSession(Order $order, Payment $payment, string $returnUrl): GatewaySession
    {
        return new GatewaySession($returnUrl.'?fake_gateway=1', (string) $payment->gateway_order_id);
    }

    public function parseWebhook(Request $request): ?GatewayEvent
    {
        $secret = (string) config('sportfit.payments.webhook_secret');
        $signature = (string) $request->header('X-Signature');

        if ($secret === '' || ! hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature)) {
            return null;
        }

        $data = json_decode($request->getContent(), true);
        if (! is_array($data) || empty($data['event_id']) || empty($data['reference']) || empty($data['status'])) {
            return null;
        }

        return new GatewayEvent(
            (string) $data['event_id'],
            (string) $data['reference'],
            (string) $data['status'],
            isset($data['amount_minor']) ? (int) $data['amount_minor'] : null,
            isset($data['payment_id']) ? (string) $data['payment_id'] : null,
            $data,
        );
    }

    public function fetchStatus(Payment $payment): ?GatewayEvent
    {
        $known = self::$statuses[$payment->gateway_order_id] ?? null;

        if (! $known) {
            return null;
        }

        return new GatewayEvent(
            'fetch-'.$payment->gateway_order_id.'-'.$known['status'],
            (string) $payment->gateway_order_id,
            $known['status'],
            $known['amount_minor'] ?? null,
            'fake-'.$payment->gateway_order_id,
            $known,
        );
    }
}
