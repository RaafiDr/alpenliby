<?php

namespace App\Enums;

enum SanctionType: string
{
    case Peringatan = 'peringatan';
    case Suspend = 'suspend';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Peringatan => 'Peringatan',
            self::Suspend => 'Suspend',
        };
    }
}
