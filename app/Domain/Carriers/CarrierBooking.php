<?php

namespace App\Domain\Carriers;

final readonly class CarrierBooking
{
    public function __construct(
        public string $trackingNumber,
        public ?string $labelUrl = null,
    ) {}
}
