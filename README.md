<div align="center">

# 📚 Alpenliby

**Sistem Informasi Manajemen Perpustakaan Modern Berbasis Web & PWA**

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpine.js&logoColor=black)](https://alpinejs.dev)
[![Vite](https://img.shields.io/badge/Vite-8.x-646CFF?style=for-the-badge&logo=vite&logoColor=white)](https://vite.dev)
[![PWA](https://img.shields.io/badge/PWA-Ready-5A0FC8?style=for-the-badge&logo=pwa&logoColor=white)](https://web.dev/progressive-web-apps/)
[![Pest](https://img.shields.io/badge/Tested_with-Pest_5-22C55E?style=for-the-badge&logo=php&logoColor=white)](https://pestphp.com)
[![License](https://img.shields.io/badge/License-MIT-0F172A?style=for-the-badge)](https://opensource.org/licenses/MIT)

<p align="center">
  Solusi perpustakaan terpadu untuk sekolah dan instansi — mencakup katalog publik (OPAC), sirkulasi peminjaman berbasis QR, buku induk, cetak kartu &amp; label siap cetak (CR80 &amp; F4), kiosk buku tamu, portal anggota mandiri, hingga dukungan Progressive Web App (PWA).
</p>

[Fitur Utama](#-fitur-utama) •
[Hak Akses](#-hak-akses-pengguna) •
[Tech Stack](#-tech-stack) •
[Instalasi](#-panduan-instalasi) •
[Otomasi](#-otomasi--scheduler) •
[Pengujian](#-pengujian)

</div>

---

## ✨ Fitur Utama

### 🔎 Katalog Publik (OPAC) & Pencarian Modern
- **Tampilan Koleksi & Hasil Pencarian OPAC** — Koleksi ditampilkan dalam grid sampul modern, sedangkan pencarian menampilkan daftar bergaya OPAC lengkap dengan *breadcrumb*, highlight kata kunci pencarian, waktu pencarian, jenis buku, kreator, penerbitan, nomor panggil, dan status ketersediaan real-time.
- **Filter & Quick View** — Filter berdasarkan kategori, tab *Buku Baru (New Arrivals)*, fitur *tampung* (bookmark lokal), dan modal detail buku instan.
- **Halaman Verifikasi QR Publik** — Pemindaian QR pada label buku (`/c/{qr_token}`) dan kartu anggota (`/m/{qr_token}`) menampilkan status secara aman tanpa mengekspos data sensitif ke pengunjung umum.

### 🔄 Sirkulasi & Layanan Peminjaman
- **Peminjaman & Pengembalian Cepat** — Mendukung pemindaian QR melalui kamera perangkat (`html5-qrcode`) maupun scanner eksternal.
- **Perpanjangan & Peminjaman Kolektif** — Mendukung perpanjangan pinjaman, peminjaman rombongan/grup, serta reservasi buku berbasis antrean **FIFO** saat seluruh eksemplar sedang dipinjam.
- **Denda, Hari Libur & Sanksi Otomatis** — Perhitungan jatuh tempo dan denda menghormati jam operasional perpustakaan serta kalender hari libur, lengkap dengan pembayaran/pembebasan denda dan sanksi otomatis.

### 📖 Manajemen Koleksi, Eksemplar & Buku Induk
- **Multi-Eksemplar & Riwayat Pergerakan** — Setiap judul buku dapat memiliki banyak eksemplar fisik dengan rak, status, kondisi, dan kartu riwayat perpindahan rak/perbaikan.
- **Buku Induk & Ekspor Excel** — Pencatatan kolom buku induk dan ekspor daftar koleksi ke format Excel.
- **Cetak Label Buku Siap Pakai** — Cetak label QR eksemplar per buku, satuan, maupun tata letak massal ukuran **F4** dalam format PDF.

### 🪪 Keanggotaan & Kiosk Kunjungan
- **Jenis Anggota & Prefix Kode Otomatis** — Pengaturan jenis anggota (siswa, guru, dll.), aturan kuota pinjaman, masa berlaku, foto anggota, serta rotasi token QR.
- **Cetak Kartu Anggota (CR80 & F4)** — Kartu anggota PDF ukuran standar **CR80** (depan-belakang dengan QR Code besar & tajam) serta cetak massal ukuran **F4**.
- **Promosi / Kenaikan Kelas Massal** — Pembaruan kelas anggota secara massal lengkap dengan fitur *undo*.
- **Kiosk Buku Tamu (`/kunjungan`)** — Pencatatan kunjungan mandiri untuk anggota (scan QR / cari nama) maupun pengunjung tamu dengan detail keperluan.

### 📊 Portal Anggota, Laporan & Kustomisasi
- **Portal Anggota (`/portal`)** — Anggota dapat memantau pinjaman aktif, memperpanjang pinjaman mandiri, membuat/membatalkan reservasi, mengajukan usulan pengadaan buku, dan menampilkan **Kartu Anggota Digital (QR)**.
- **Stock Opname, Import/Export & Laporan** — Stock opname berbasis scan, import data Excel dengan preview & laporan baris gagal, ekspor data, serta laporan perpustakaan dalam format **PDF & Excel**.
- **Kustomisasi Branding & Backup** — Ubah nama perpustakaan, subjudul, alamat, telepon, logo kustom, dan warna tema dari panel admin, dilengkapi fitur *readiness check* dan *backup/restore* database.
- **Progressive Web App (PWA)** — Dapat diinstal di perangkat desktop/mobile dengan *service worker* dan halaman offline khusus.

---

## 👥 Hak Akses Pengguna

| Peran | Akses Utama |
| :--- | :--- |
| **Pengunjung Publik** | Katalog OPAC, pencarian buku, Kiosk Kunjungan, halaman verifikasi QR publik |
| **Anggota** | Portal anggota, kartu digital QR, pemantauan & perpanjangan pinjaman, reservasi buku, usulan pengadaan |
| **Petugas** | Manajemen buku & eksemplar, anggota, sirkulasi, pengembalian, denda, reservasi, sanksi, kunjungan, stock opname, import/export, laporan |
| **Admin** | Seluruh akses Petugas ditambah manajemen pengguna, pengaturan branding & kebijakan perpustakaan, jam operasional, hari libur, serta backup & kesiapan sistem |

---

## 🛠️ Tech Stack

| Lapisan | Teknologi |
| :--- | :--- |
| **Backend** | PHP 8.3+, Laravel 13, Laravel Breeze |
| **Frontend** | Blade, Tailwind CSS v3, Alpine.js, Vite 8 |
| **PDF & Dokumen** | `barryvdh/laravel-dompdf` (Kartu CR80/F4, Label Buku, Struk Pinjaman, Laporan) |
| **Excel** | `maatwebsite/excel` (Import/Export data & Buku Induk) |
| **QR & Scanner** | `simplesoftwareio/simple-qrcode`, `html5-qrcode` |
| **PWA** | `vite-plugin-pwa`, Workbox |
| **Testing & Style** | Pest 5, Laravel Pint |

---

## 🚀 Panduan Instalasi

### Prasyarat
- **PHP >= 8.3** (dengan ekstensi `pdo_mysql` / `pdo_sqlite`, `gd`, `zip`, `fileinfo`, `mbstring`)
- **Composer**
- **Node.js >= 20** & **NPM**
- **MySQL / MariaDB** (atau SQLite untuk pengembangan cepat)

### Langkah Instalasi

```bash
# 1. Clone repository
git clone https://github.com/RaafiDr/alpenliby.git
cd alpenliby

# 2. Install dependensi PHP & JavaScript
composer install
npm install

# 3. Salin konfigurasi environment & buat application key
cp .env.example .env
php artisan key:generate
```

Buka file `.env` dan sesuaikan koneksi database Anda (`DB_CONNECTION`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), lalu lanjutkan:

```bash
# 4. Jalankan migrasi database & buat symlink storage
php artisan migrate
php artisan storage:link

# 5. Build aset frontend (atau jalankan dev server)
npm run build
```

Untuk menjalankan server pengembangan lokal secara bersamaan (Laravel server, queue listener, dan Vite):

```bash
composer run dev
```

---

## ⏱️ Otomasi & Scheduler

Alpenliby dilengkapi perintah Artisan terjadwal untuk operasional harian (pengingat jatuh tempo, notifikasi keterlambatan, kedaluwarsa reservasi, sanksi otomatis, penonaktifan anggota kedaluwarsa, pengingat impor hari libur, dan backup database).

Pada server produksi, tambahkan cron job standar Laravel berikut agar seluruh jadwal berjalan otomatis:

```cron
* * * * * cd /path-to-alpenliby && php artisan schedule:run >> /dev/null 2>&1
```

---

## 🧪 Pengujian

Jalankan seluruh test suite menggunakan **Pest**:

```bash
php artisan test
```

Atau jalankan file pengujian tertentu:

```bash
vendor/bin/pest tests/Feature/CatalogSearchViewTest.php
```

---

## 📂 Struktur Direktori Utama

```text
alpenliby/
├── app/
│   ├── Console/Commands/   # Command backup, restore, notifikasi, sanksi, & simulasi
│   ├── Enums/              # Enum status eksemplar, denda, peran, kunjungan, dll.
│   ├── Exports/            # Ekspor Excel data perpustakaan & Buku Induk
│   ├── Http/Controllers/   # Controller Admin, Portal Anggota, Katalog Publik, & Kiosk
│   ├── Models/             # Model Eloquent (Book, BookCopy, Member, Loan, Visit, dll.)
│   └── Services/           # Layanan bisnis (Branding, CodeGenerator, Import/Export, Sirkulasi)
├── database/migrations/    # Skema database & migrasi
├── resources/views/
│   ├── admin/              # Panel admin & petugas
│   ├── components/         # Komponen Blade reusable (OPAC search, scanner, PWA, dll.)
│   ├── kiosk/              # Tampilan kiosk kunjungan
│   ├── pdf/                # Template PDF (kartu CR80/F4, label buku, struk, laporan)
│   ├── portal/             # Portal mandiri anggota
│   └── public/             # Katalog publik & halaman QR publik
└── tests/                  # Feature & Unit tests berbasis Pest
```

---

## 📄 Lisensi

Proyek ini dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).

<div align="center">
  <sub>Dibangun dengan Laravel untuk mendukung digitalisasi manajemen perpustakaan.</sub>
</div>
