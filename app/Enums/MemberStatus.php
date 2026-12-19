<?php

namespace App\Enums;

enum MemberStatus: string
{
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';
    case Suspend = 'suspend';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Nonaktif',
            self::Suspend => 'Suspend',
        };
    }
}
