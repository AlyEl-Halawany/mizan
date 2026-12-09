<?php

namespace App\Enums;

enum ShipmentStatus: string
{
    case Created = 'created';
    case PickupScheduled = 'pickup_scheduled';
    case PickedUp = 'picked_up';
    case InTransit = 'in_transit';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Created',
            self::PickupScheduled => 'Pickup scheduled',
            self::PickedUp => 'Picked up',
            self::InTransit => 'In transit',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::Failed => 'Failed attempt',
            self::Returned => 'Returned',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Tone used by the console for status badges. */
    public function tone(): string
    {
        return match ($this) {
            self::Created, self::PickupScheduled => 'neutral',
            self::PickedUp, self::InTransit, self::OutForDelivery => 'progress',
            self::Delivered => 'success',
            self::Failed => 'warning',
            self::Returned, self::Cancelled => 'danger',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Delivered, self::Returned, self::Cancelled], true);
    }

    public function holdsCash(): bool
    {
        return in_array($this, [self::Delivered], true);
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
