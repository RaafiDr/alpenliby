<?php

namespace App\Enums;

enum ImportType: string
{
    case Anggota = 'anggota';
    case Buku = 'buku';
    case Libur = 'libur';
    case PinjamanBerjalan = 'pinjaman_berjalan';
    case KenaikanKelas = 'kenaikan_kelas';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Anggota => 'Anggota',
            self::Buku => 'Buku',
            self::Libur => 'Hari Libur',
            self::PinjamanBerjalan => 'Pinjaman Berjalan',
            self::KenaikanKelas => 'Kenaikan Kelas',
        };
    }

    /**
     * Get the template headings for this import type.
     *
     * @return array<int, string>
     */
    public function headings(): array
    {
        return match ($this) {
            self::Anggota => ['nama', 'nis', 'jenis_anggota', 'email', 'telepon', 'alamat', 'tanggal_daftar', 'tanggal_kadaluarsa', 'kelas', 'tahun_ajaran', 'penanggung_jawab'],
            self::Buku => ['no', 'no_induk', 'hari_tanggal', 'judul_buku', 'pengarang', 'kota_terbit', 'penerbit', 'tahun_terbit', 'isbn', 'jumlah', 'sumber', 'harga', 'bulan', 'no_klasifikasi', 'deskripsi'],
            self::Libur => ['tanggal', 'nama', 'jenis'],
            self::PinjamanBerjalan => ['kode_anggota', 'barcode', 'tanggal_pinjam', 'jatuh_tempo'],
            self::KenaikanKelas => [],
        };
    }
}
