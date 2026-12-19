<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Petugas = 'petugas';
    case Anggota = 'anggota';

    /**
     * Get the human-readable Indonesian label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Petugas => 'Petugas',
            self::Anggota => 'Anggota',
        };
    }

    /**
     * Determine whether this role has staff access to the admin panel.
     */
    public function isStaff(): bool
    {
        return $this === self::Admin || $this === self::Petugas;
    }
}
