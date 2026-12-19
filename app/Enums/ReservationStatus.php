<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Antre = 'antre';
    case SiapDiambil = 'siap_diambil';
    case Selesai = 'selesai';
    case Hangus = 'hangus';
    case Dibatalkan = 'dibatalkan';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Antre => 'Antre',
            self::SiapDiambil => 'Siap Diambil',
            self::Selesai => 'Selesai',
            self::Hangus => 'Hangus',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Determine whether the reservation is still part of an active queue.
     */
    public function isActive(): bool
    {
        return $this === self::Antre || $this === self::SiapDiambil;
    }
}
