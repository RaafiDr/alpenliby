<?php

namespace App\Enums;

enum HolidaySource: string
{
    case Impor = 'impor';
    case Manual = 'manual';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Impor => 'Impor',
            self::Manual => 'Manual',
        };
    }
}
