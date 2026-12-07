<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
            self::Maintenance => 'Perawatan (Maintenance)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'bg-success-subtle text-success',
            self::Inactive => 'bg-secondary-subtle text-secondary',
            self::Maintenance => 'bg-warning-subtle text-warning-emphasis',
        };
    }
}
