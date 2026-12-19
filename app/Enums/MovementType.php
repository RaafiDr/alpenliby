<?php

namespace App\Enums;

enum MovementType: string
{
    case Masuk = 'masuk';
    case Pinjam = 'pinjam';
    case Kembali = 'kembali';
    case TahanReservasi = 'tahan_reservasi';
    case PindahRak = 'pindah_rak';
    case Perbaikan = 'perbaikan';
    case SelesaiPerbaikan = 'selesai_perbaikan';
    case Hilang = 'hilang';
    case Ditemukan = 'ditemukan';
    case Dihapus = 'dihapus';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Buku Masuk',
            self::Pinjam => 'Dipinjam',
            self::Kembali => 'Dikembalikan',
            self::TahanReservasi => 'Ditahan untuk Reservasi',
            self::PindahRak => 'Pindah Rak',
            self::Perbaikan => 'Dikirim Perbaikan',
            self::SelesaiPerbaikan => 'Selesai Perbaikan',
            self::Hilang => 'Dilaporkan Hilang',
            self::Ditemukan => 'Ditemukan Kembali',
            self::Dihapus => 'Dikeluarkan dari Koleksi',
        };
    }

    /**
     * Resolve the resulting copy location for this movement type.
     */
    public function targetLocation(): CopyLocation
    {
        return match ($this) {
            self::Masuk, self::Kembali, self::PindahRak, self::SelesaiPerbaikan, self::Ditemukan => CopyLocation::DiRak,
            self::Pinjam => CopyLocation::Dipinjam,
            self::TahanReservasi => CopyLocation::Ditahan,
            self::Perbaikan => CopyLocation::Perbaikan,
            self::Hilang => CopyLocation::Hilang,
            self::Dihapus => CopyLocation::Dihapus,
        };
    }
}
