<?php

namespace App\Enums;

enum CopyCondition: string
{
    case Baik = 'baik';
    case Rusak = 'rusak';
    case Hilang = 'hilang';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Baik => 'Baik',
            self::Rusak => 'Rusak',
            self::Hilang => 'Hilang',
        };
    }
}
