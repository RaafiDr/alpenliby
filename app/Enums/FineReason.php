<?php

namespace App\Enums;

enum FineReason: string
{
    case Terlambat = 'terlambat';
    case Hilang = 'hilang';
    case Rusak = 'rusak';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Terlambat => 'Terlambat',
            self::Hilang => 'Buku Hilang',
            self::Rusak => 'Buku Rusak',
        };
    }
}
