<?php

namespace App\Enums;

enum CarrierEventStatus: string
{
    case Received = 'received';
    case Applied = 'applied';
    case Ignored = 'ignored';
    case Quarantined = 'quarantined';
    case Failed = 'failed';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Received => 'neutral',
            self::Applied => 'success',
            self::Ignored => 'neutral',
            self::Quarantined => 'warning',
            self::Failed => 'danger',
        };
    }
}
