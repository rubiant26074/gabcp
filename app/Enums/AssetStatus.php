<?php

declare(strict_types=1);

namespace App\Enums;

enum AssetStatus: string
{
    case Operational = 'operational';
    case Maintenance = 'maintenance';
    case Broken = 'broken';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Operational => 'Operasional',
            self::Maintenance => 'Maintenance',
            self::Broken => 'Rusak',
            self::Retired => 'Nonaktif / Pensiun',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Operational => 'emerald',
            self::Maintenance => 'amber',
            self::Broken => 'rose',
            self::Retired => 'slate',
        };
    }
}
