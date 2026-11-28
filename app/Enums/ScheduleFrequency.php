<?php

declare(strict_types=1);

namespace App\Enums;

enum ScheduleFrequency: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';
    case Bimonthly = 'bimonthly';
    case Quarterly = 'quarterly';
    case Semiannual = 'semiannual';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Daily => 'Harian',
            self::Weekly => 'Mingguan',
            self::Monthly => 'Bulanan',
            self::Bimonthly => '2 Bulanan',
            self::Quarterly => '3 Bulanan',
            self::Semiannual => '6 Bulanan',
            self::Yearly => 'Tahunan',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Daily => 'emerald',
            self::Weekly => 'sky',
            self::Monthly => 'amber',
            self::Bimonthly => 'indigo',
            self::Quarterly => 'purple',
            self::Semiannual => 'cyan',
            self::Yearly => 'rose',
        };
    }
}
