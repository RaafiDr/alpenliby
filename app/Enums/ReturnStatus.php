<?php

namespace App\Enums;

enum ReturnStatus: string
{
    case Dipinjam = 'dipinjam';
    case Kembali = 'kembali';
    case Hilang = 'hilang';
    case Rusak = 'rusak';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Dipinjam => 'Dipinjam',
            self::Kembali => 'Kembali (Baik)',
            self::Hilang => 'Hilang',
            self::Rusak => 'Rusak',
        };
    }
}
