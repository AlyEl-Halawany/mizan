<?php

namespace App\Domain\Carriers;

use App\Models\Shipment;

interface CarrierGateway
{
    /** Hand a shipment to the carrier and return its booking details. */
    public function book(Shipment $shipment): CarrierBooking;
}
