<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Webhooks\CarrierEventIngestor;
use App\Domain\Webhooks\WebhookSigner;
use App\Http\Controllers\Controller;
use App\Models\Carrier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrierWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        Carrier $carrier,
        WebhookSigner $signer,
        CarrierEventIngestor $ingestor,
    ): JsonResponse {
        $body = $request->getContent();

        $verified = $signer->verify(
            carrier: $carrier,
            timestamp: $request->header('X-Mizan-Timestamp'),
            signature: $request->header('X-Mizan-Signature'),
            body: $body,
        );

        if (! $verified) {
            return response()->json([
                'error' => ['code' => 'invalid_signature', 'message' => 'The webhook signature is missing, stale or wrong.'],
            ], 401);
        }

        $payload = json_decode($body, true);

        if (! is_array($payload)) {
            return response()->json([
                'error' => ['code' => 'invalid_payload', 'message' => 'The webhook body is not a JSON object.'],
            ], 422);
        }

        $result = $ingestor->handle($carrier, $payload);
        $event = $result['event'];

        return response()->json([
            'data' => [
                'event_id' => $event->external_event_id,
                'status' => $event->status->value,
                'duplicate' => $result['duplicate'],
                'shipment_reference' => $event->shipment?->reference,
            ],
        ], $result['duplicate'] ? 200 : 202);
    }
}
