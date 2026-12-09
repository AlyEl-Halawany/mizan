<?php

namespace App\Domain\Carriers;

use App\Models\Shipment;
use Illuminate\Support\Str;

/**
 * Local carrier used for development, tests and the demo deployment. A real
 * carrier client implements the same interface and is selected in config.
 */
class StubCarrierGateway implements CarrierGateway
{
    public function book(Shipment $shipment): CarrierBooking
    {
        return new CarrierBooking(
            trackingNumber: strtoupper($shipment->carrier?->code ?? 'MZ').'-'.Str::upper(Str::random(10)),
        );
    }
}
