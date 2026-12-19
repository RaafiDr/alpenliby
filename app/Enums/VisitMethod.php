<?php

namespace App\Enums;

enum VisitMethod: string
{
    case Qr = 'qr';
    case Barcode = 'barcode';
    case Manual = 'manual';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Qr => 'QR',
            self::Barcode => 'Barcode',
            self::Manual => 'Manual',
        };
    }
}
