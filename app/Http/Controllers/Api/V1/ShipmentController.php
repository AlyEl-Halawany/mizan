<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Shipments\ShipmentCreator;
use App\Domain\Shipments\ShipmentStateMachine;
use App\Enums\ActorType;
use App\Enums\ShipmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RescheduleShipmentRequest;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Carrier;
use App\Models\Merchant;
use App\Models\Shipment;
use App\Models\Zone;
use App\Support\Auditor;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        /** @var Merchant $merchant */
        $merchant = $request->attributes->get('merchant');

        $query = Shipment::query()
            ->with(['carrier', 'zone'])
            ->where('merchant_id', $merchant->id)
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        if ($request->filled('governorate')) {
            $query->where('governorate', (string) $request->input('governorate'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', (string) $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', (string) $request->input('to'));
        }

        return ShipmentResource::collection($query->paginate((int) $request->integer('per_page', 25)));
    }

    public function store(StoreShipmentRequest $request, ShipmentCreator $creator): JsonResponse
    {
        /** @var Merchant $merchant */
        $merchant = $request->attributes->get('merchant');
        $key = $request->attributes->get('api_key');

        $carrier = Carrier::query()->where('code', (string) $request->input('carrier_code'))->firstOrFail();
        $zone = Zone::query()->where('code', (string) $request->input('zone_code'))->firstOrFail();

        $shipment = $creator->create(
            merchant: $merchant,
            carrier: $carrier,
            zone: $zone,
            data: [
                'recipient_name' => (string) $request->input('recipient_name'),
                'recipient_phone' => (string) $request->input('recipient_phone'),
                'recipient_phone_alt' => $request->input('recipient_phone_alt'),
                'address_line' => (string) $request->input('address_line'),
                'city' => (string) $request->input('city'),
                'governorate' => (string) $request->input('governorate'),
                'weight_g' => $request->integer('weight_g'),
                'cod_amount_piastres' => $request->filled('cod_amount') ? Money::parse((string) $request->input('cod_amount')) : 0,
                'declared_value_piastres' => $request->filled('declared_value') ? Money::parse((string) $request->input('declared_value')) : 0,
                'insured' => $request->boolean('insured'),
                'scheduled_pickup_date' => $request->input('scheduled_pickup_date'),
                'notes' => $request->input('notes'),
            ],
            actorType: ActorType::ApiKey,
            actorId: $key?->prefix,
        );

        return (new ShipmentResource($shipment->load(['carrier', 'zone', 'events'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, string $reference): ShipmentResource
    {
        return new ShipmentResource($this->find($request, $reference)->load(['carrier', 'zone', 'events']));
    }

    public function cancel(Request $request, string $reference, ShipmentStateMachine $stateMachine): ShipmentResource
    {
        $shipment = $this->find($request, $reference);

        $stateMachine->transition(
            shipment: $shipment,
            to: ShipmentStatus::Cancelled,
            actorType: ActorType::ApiKey,
            actorId: (string) $request->attributes->get('api_key')?->prefix,
            reason: $request->filled('reason') ? (string) $request->input('reason') : 'cancelled_by_merchant',
        );

        return new ShipmentResource($shipment->load(['carrier', 'zone', 'events']));
    }

    public function reschedule(RescheduleShipmentRequest $request, string $reference): ShipmentResource
    {
        $shipment = $this->find($request, $reference);

        abort_if(
            in_array($shipment->status, [ShipmentStatus::Delivered, ShipmentStatus::Returned, ShipmentStatus::Cancelled], true),
            409,
            'A closed shipment cannot be rescheduled.'
        );

        $previous = $shipment->scheduled_pickup_date?->toDateString();

        $shipment->update(['scheduled_pickup_date' => (string) $request->input('scheduled_pickup_date')]);

        Auditor::record(
            action: 'shipment.rescheduled',
            subject: $shipment,
            changes: ['from' => $previous, 'to' => (string) $request->input('scheduled_pickup_date')],
            merchantId: $shipment->merchant_id,
            actorType: ActorType::ApiKey,
            actorId: (string) $request->attributes->get('api_key')?->prefix,
        );

        return new ShipmentResource($shipment->load(['carrier', 'zone', 'events']));
    }

    private function find(Request $request, string $reference): Shipment
    {
        /** @var Merchant $merchant */
        $merchant = $request->attributes->get('merchant');

        return Shipment::query()
            ->where('merchant_id', $merchant->id)
            ->where('reference', $reference)
            ->firstOrFail();
    }
}
