<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Owner = 'owner';
    case Ops = 'ops';
    case Finance = 'finance';
    case Viewer = 'viewer';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function canManageShipments(): bool
    {
        return in_array($this, [self::Admin, self::Owner, self::Ops], true);
    }

    public function canManageMoney(): bool
    {
        return in_array($this, [self::Admin, self::Owner, self::Finance], true);
    }

    public function canManageSettings(): bool
    {
        return in_array($this, [self::Admin, self::Owner], true);
    }

    public function isPlatformAdmin(): bool
    {
        return $this === self::Admin;
    }
}
