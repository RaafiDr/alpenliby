<?php

namespace App\Enums;

enum FineStatus: string
{
    case BelumBayar = 'belum_bayar';
    case Lunas = 'lunas';
    case Dibebaskan = 'dibebaskan';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::BelumBayar => 'Belum Bayar',
            self::Lunas => 'Lunas',
            self::Dibebaskan => 'Dibebaskan',
        };
    }
}
