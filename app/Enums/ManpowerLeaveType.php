<?php

declare(strict_types=1);

namespace App\Enums;

enum ManpowerLeaveType: string
{
    case Cuti = 'cuti';
    case Izin = 'izin';
    case Sakit = 'sakit';
    case Off = 'off';

    public function label(): string
    {
        return match ($this) {
            self::Cuti => 'Cuti',
            self::Izin => 'Izin',
            self::Sakit => 'Sakit',
            self::Off => 'Libur / Off',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Cuti => 'amber',
            self::Izin => 'sky',
            self::Sakit => 'rose',
            self::Off => 'slate',
        };
    }
}
