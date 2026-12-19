<?php

namespace App\Enums;

enum PurchaseRequestStatus: string
{
    case Baru = 'baru';
    case Dipertimbangkan = 'dipertimbangkan';
    case Disetujui = 'disetujui';
    case Dibeli = 'dibeli';
    case Ditolak = 'ditolak';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Baru => 'Baru',
            self::Dipertimbangkan => 'Dipertimbangkan',
            self::Disetujui => 'Disetujui',
            self::Dibeli => 'Dibeli',
            self::Ditolak => 'Ditolak',
        };
    }

    /**
     * Determine whether this status is still open for processing.
     */
    public function isOpen(): bool
    {
        return $this === self::Baru || $this === self::Dipertimbangkan || $this === self::Disetujui;
    }

    /**
     * Get the allowed next statuses from this status.
     *
     * @return array<int, self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Baru => [self::Dipertimbangkan, self::Disetujui, self::Ditolak],
            self::Dipertimbangkan => [self::Disetujui, self::Ditolak],
            self::Disetujui => [self::Dibeli, self::Ditolak],
            self::Dibeli, self::Ditolak => [],
        };
    }
}
