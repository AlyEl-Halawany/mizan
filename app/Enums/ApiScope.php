<?php

namespace App\Enums;

enum ApiScope: string
{
    case ShipmentsRead = 'shipments:read';
    case ShipmentsWrite = 'shipments:write';
    case SettlementsRead = 'settlements:read';
    case ReportsRead = 'reports:read';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
