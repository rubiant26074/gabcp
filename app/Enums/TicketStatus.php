<?php

declare(strict_types=1);

namespace App\Enums;

enum TicketStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Menunggu',
            self::InProgress => 'Diproses',
            self::Resolved => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Open => 'amber',
            self::InProgress => 'blue',
            self::Resolved => 'emerald',
            self::Rejected => 'rose',
        };
    }
}
