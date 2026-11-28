<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Supervisor = 'supervisor';
    case Manpower = 'manpower';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Supervisor => 'Supervisor GA',
            self::Manpower => 'Manpower / Staff',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Admin => 'purple',
            self::Supervisor => 'blue',
            self::Manpower => 'teal',
        };
    }

    public function canManageOperations(): bool
    {
        return match ($this) {
            self::Admin, self::Supervisor => true,
            self::Manpower => false,
        };
    }
}
