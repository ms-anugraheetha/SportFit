<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use App\Services\Payments\PaymentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Receives gateway notifications. Answers 200 for anything genuine (even repeats) so gateways stop retrying. */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentManager $manager, PaymentService $payments): JsonResponse
    {
        $gateway = $manager->gateway();
        abort_if($gateway === null, 404);

        $event = $gateway->parseWebhook($request);
        abort_if($event === null, 400, 'Invalid signature or payload');

        return response()->json(['result' => $payments->handleEvent($event)]);
    }
}
