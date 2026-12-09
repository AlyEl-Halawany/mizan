<?php

namespace App\Enums;

enum MatchStatus: string
{
    case Pending = 'pending';
    case Matched = 'matched';
    case Short = 'short';
    case Over = 'over';
    case Duplicate = 'duplicate';
    case Unmatched = 'unmatched';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Matched => 'Matched',
            self::Short => 'Short paid',
            self::Over => 'Over paid',
            self::Duplicate => 'Duplicate line',
            self::Unmatched => 'Unknown shipment',
        };
    }

    public function isException(): bool
    {
        return ! in_array($this, [self::Pending, self::Matched], true);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'neutral',
            self::Matched => 'success',
            self::Short, self::Over => 'warning',
            self::Duplicate, self::Unmatched => 'danger',
        };
    }
}
