<?php

declare(strict_types=1);

namespace App\Enums;

enum TaskScheduleType: string
{
    case Fixed = 'fixed';
    case Adhoc = 'adhoc';

    public function label(): string
    {
        return match ($this) {
            self::Fixed => 'Jadwal Tetap',
            self::Adhoc => 'Ad-Hoc (Mendadak)',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Fixed => 'indigo',
            self::Adhoc => 'orange',
        };
    }
}
