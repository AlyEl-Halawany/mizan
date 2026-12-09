<?php

namespace App\Exceptions;

class TariffNotConfigured extends DomainRuleViolation
{
    public static function forZone(string $zoneCode): self
    {
        return new self("No active tariff covers this weight for zone [{$zoneCode}].");
    }
}
