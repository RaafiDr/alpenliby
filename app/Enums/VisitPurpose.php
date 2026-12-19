<?php

namespace App\Enums;

enum VisitPurpose: string
{
    case Baca = 'baca';
    case Pinjam = 'pinjam';
    case Kembali = 'kembali';
    case Lainnya = 'lainnya';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Baca => 'Membaca',
            self::Pinjam => 'Meminjam',
            self::Kembali => 'Mengembalikan',
            self::Lainnya => 'Lainnya',
        };
    }
}
