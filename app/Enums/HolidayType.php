<?php

namespace App\Enums;

enum HolidayType: string
{
    case Nasional = 'nasional';
    case CutiBersama = 'cuti_bersama';
    case Perpustakaan = 'perpustakaan';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Nasional => 'Libur Nasional',
            self::CutiBersama => 'Cuti Bersama',
            self::Perpustakaan => 'Libur Perpustakaan',
        };
    }
}
