<?php

namespace App\Enums;

enum CopyLocation: string
{
    case DiRak = 'di_rak';
    case Dipinjam = 'dipinjam';
    case Ditahan = 'ditahan';
    case Perbaikan = 'perbaikan';
    case Hilang = 'hilang';
    case Dihapus = 'dihapus';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::DiRak => 'Di Rak',
            self::Dipinjam => 'Dipinjam',
            self::Ditahan => 'Ditahan (Reservasi)',
            self::Perbaikan => 'Perbaikan',
            self::Hilang => 'Hilang',
            self::Dihapus => 'Dihapus',
        };
    }
}
