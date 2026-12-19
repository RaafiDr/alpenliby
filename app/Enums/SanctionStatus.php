<?php

namespace App\Enums;

enum SanctionStatus: string
{
    case Aktif = 'aktif';
    case Berakhir = 'berakhir';
    case Dicabut = 'dicabut';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Berakhir => 'Berakhir',
            self::Dicabut => 'Dicabut',
        };
    }
}
