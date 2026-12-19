<?php

namespace App\Enums;

enum CopyStatus: string
{
    case Tersedia = 'tersedia';
    case Dipinjam = 'dipinjam';
    case Ditahan = 'ditahan';
    case Nonaktif = 'nonaktif';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Tersedia => 'Tersedia',
            self::Dipinjam => 'Dipinjam',
            self::Ditahan => 'Ditahan',
            self::Nonaktif => 'Nonaktif',
        };
    }
}
