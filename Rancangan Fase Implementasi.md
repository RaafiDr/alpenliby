# Rancangan Implementasi Per Fase — Sistem Manajemen Perpustakaan

Dokumen ini memecah spesifikasi pada [Rancangan Sistem Perpustakaan.md](Rancangan%20Sistem%20Perpustakaan.md) menjadi rencana pengerjaan bertahap yang siap dieksekusi pada proyek Laravel ini.

---

## Kondisi Awal Proyek (Baseline)

Berdasarkan kondisi repositori saat ini:
- **Framework:** Laravel 13 (`laravel/framework`), Laravel Breeze (`blade` + Alpine.js + Tailwind CSS), `laravel/boost`, Pest, Laravel Pint.
- **Database & Queue:** `.env` mengarah ke MySQL (`alpenliby`), `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.
- **Migrasi yang tersedia:** baru migrasi bawaan Laravel (`users`, `cache`, `jobs`). Belum ada tabel, model, enum, service, ataupun halaman modul perpustakaan.

---

## Ringkasan Peta Fase

| Fase | Fokus Utama | Milestone |
|---|---|---|
| **Fase 0** | Setup environment, Laravel Boost, keputusan aturan awal, paket dasar | Lingkungan siap jalan |
| **Fase 1** | Autentikasi, peran (`admin`, `petugas`, `anggota`), layout, pengaturan dasar | Fondasi aplikasi |
| **Fase 2** | Master data (anggota, kategori, rak, buku, eksemplar), `CodeGenerator`, QR/Barcode & cetak | Katalog & inventaris siap |
| **Fase 3** | Hari libur, jam operasional, `DueDateCalculator`, pinjam, kembali, `FineCalculator`, kartu pergerakan | **MVP Sirkulasi Siap Pakai** |
| **Fase 4** | PWA (`manifest`, service worker, halaman offline) & scan kamera browser | Aplikasi bisa di-install & scan HP |
| **Fase 5** | Perpanjangan, reservasi FIFO, sanksi bertahap, libur mendadak, job harian & notifikasi | Otomasi & aturan lanjutan aktif |
| **Fase 6** | Kunjungan, usulan pengadaan, peminjaman massal, stok opname, impor/ekspor Excel, kenaikan kelas | Fitur operasional lengkap |
| **Fase 7** | 13 laporan (PDF/Excel) & Portal Anggota (`/portal/...`) | Layanan mandiri & analitik |
| **Fase 8** | Migrasi data lama, uji paralel, hardening server/HTTPS, backup & go-live | Siap produksi |

---

## Fase 0 — Persiapan Lingkungan & Keputusan Awal

**Tujuan:** Memastikan infrastruktur lokal stabil dan keputusan bisnis yang memengaruhi skema/logika sudah ditetapkan sebelum coding dimulai.

### Tugas
1. **Konfigurasi PHP & Server Lokal**
   - Naikkan `max_execution_time` di `php.ini` (mis. `120` detik untuk dev Windows) agar kompilasi view awal tidak memicu timeout.
   - Set `APP_TIMEZONE=Asia/Jakarta` dan `APP_LOCALE=id` (di `config/app.php` / `.env`).
   - Pastikan database MySQL `alpenliby` aktif dan jalankan `php artisan migrate`.
2. **Setup Agent & Standar Kode**
   - Jalankan `php artisan boost:install` sesuai panduan `AGENTS.md`.
   - Siapkan konfigurasi Pest (`tests/Unit`, `tests/Feature`) dan `laravel/pint`.
3. **Kunci Keputusan Awal (dari Bagian 15)**
   Gunakan nilai default berikut jika belum ada keputusan lain (tetap dibuat configurable di `library_settings`):
   - Mode jatuh tempo: **Mode A (`geser`)**.
   - Basis perpanjangan: **`tanggal_perpanjang`**.
   - Batas denda belum lunas: **Rp10.000**.
   - Lama penahanan reservasi: **2 hari buka**.
   - Aturan sanksi: **3 kali terlambat dalam 90 hari → suspend 7 hari**.
   - Kanal notifikasi tahap awal: **Email (SMTP/log)**, dengan antarmuka adapter agar WhatsApp gateway mudah disambungkan.

### Kriteria Selesai (Definition of Done)
- `php artisan migrate` dan `php artisan test` berjalan sukses tanpa error.
- Keputusan awal terdokumentasi di seeder `library_settings`.

---

## Fase 1 — Fondasi, Autentikasi, Peran & Tata Letak

**Tujuan:** Membangun sistem login berbasis peran, kontrol akses halaman, pengaturan awal, dan kerangka UI admin/petugas.

### Ruang Lingkup Teknis
1. **Database & Enum**
   - Migrasi tambahan pada `users`: `role` (`admin`, `petugas`, `anggota`), `is_active` (`boolean`, default `true`).
   - Migrasi `library_settings` (`key_name`, `value`) dan `library_hours` (`weekday`, `is_closed`, `open_time`, `close_time`).
   - Migrasi `activity_logs` (`user_id`, `action`, `detail`, `created_at`).
   - Buat PHP Backed Enum: `app/Enums/Role.php`.
2. **Otorisasi & Middleware**
   - Middleware / Gate untuk memisahkan akses:
     - `/admin/*`: hanya `admin` dan `petugas` yang `is_active = true`.
     - `/admin/users`, `/admin/settings`, `/admin/hours`, `/admin/holidays`: khusus `admin`.
     - `/portal/*`: khusus `anggota` (atau pengguna yang tertaut ke `members`).
   - Blokir login jika `is_active = false`.
3. **Seeder Dasar**
   - Akun awal `admin` dan `petugas`.
   - Default `library_hours` (Senin–Jum'at buka, Sabtu-Minggu `is_closed = true`).
   - Default `library_settings` (`due_date_mode`, `max_unpaid_fine`, `reservation_hold_days`, `renew_base`, `late_strike_limit`, `late_strike_window_days`, `suspend_days`, `recalc_due_on_holiday`).
4. **UI & Modul Awal**
   - Layout panel admin/petugas responsif (sidebar/navbar mobile-friendly dengan Blade + Tailwind + Alpine.js).
   - CRUD Pengguna (`/admin/users`) khusus admin (tambah petugas, nonaktifkan akun, reset password).
   - Halaman Pengaturan Umum (`/admin/settings`) dan Jam Operasional (`/admin/hours`).

### Pengujian Fase 1
- Pengguna nonaktif tidak bisa login.
- Role `anggota` mendapat `403` saat mengakses `/admin/*`.
- Role `petugas` mendapat `403` saat mengakses `/admin/users` atau `/admin/settings`.

---

## Fase 2 — Data Master, Katalog, Rak, Anggota, Barcode & QR

**Tujuan:** Petugas bisa mengelola seluruh data anggota, katalog, rak, dan eksemplar fisik beserta pelacakan posisi dan cetak label/kartu.

### Paket Tambahan
- `picqer/php-barcode-generator` (Code128)
- `simplesoftwareio/simple-qrcode` (QR code)
- `barryvdh/laravel-dompdf` (cetak kartu & label PDF)

### Ruang Lingkup Teknis
1. **Migrasi & Model (`SoftDeletes` pada `Member`, `Book`, `BookCopy`)**
   - `member_types` (`name`, `max_loans`, `loan_days`, `max_renewals`, `fine_per_day`, `membership_months`).
   - `members` (`user_id` nullable unique, `member_code` unique, `qr_token` unique, `member_type_id`, `name`, `id_number`, `email`, `phone`, `address`, `photo_url`, `joined_at`, `expired_at`, `status`, `suspended_until`, `is_group`, `contact_person`, `class_name`, `academic_year`, `deleted_at`).
   - `categories` (`name`, `is_reference`).
   - `shelves` (`code` unique, `name`, `room`, `note`, `is_active`).
   - `books` (`isbn`, `title`, `author`, `publisher`, `year`, `category_id`, `price`, `description`, `cover_url`, `deleted_at`).
   - `book_copies` (`book_id`, `barcode` unique, `qr_token` unique, `shelf_id`, `location`, `condition_`, `status`, `label_printed_at`, `deleted_at`).
   - `book_movements` (append-only ledger; blokir `updating` & `deleting` lewat model event).
   - Indeks sesuai Bagian 5.3.
2. **Enum & Service**
   - Enum: `CopyLocation`, `CopyCondition`, `CopyStatus`, `MemberStatus`, `MovementType`.
   - `CodeGenerator`: generator otomatis `member_code` (mis. `AG-2026-00001`), `barcode` eksemplar (`BK-000123-01`), dan `qr_token` acak kriptografis (dapat dirotasi saat kartu/label hilang tanpa mengubah kode utama).
   - `MovementLogger`: satu-satunya pintu tulis `book_movements` yang sekaligus memperbarui `book_copies.location`.
3. **CRUD & Halaman**
   - CRUD Jenis Anggota (`/admin/member-types`), Anggota (`/admin/members`), Kategori (`/admin/categories`), Rak (`/admin/shelves`), Buku & Eksemplar (`/admin/books`).
   - Pencatatan otomatis `MovementType::Masuk` saat eksemplar dibuat, dan `MovementType::PindahRak` / `Perbaikan` / `Hilang` / `Dihapus` pada halaman Kartu Pergerakan Eksemplar.
   - Endpoint pencarian cepat JSON (`/admin/api/lookup?code=...`) yang mencocokkan `barcode`/`member_code` terlebih dahulu lalu `qr_token`.
4. **Cetak & Halaman QR Publik**
   - Cetak Label Buku PDF (ukuran 50×25 mm: barcode Code128, kode, nomor panggil, rak, QR; satuan & massal, mencatat `label_printed_at`).
   - Cetak Kartu Anggota PDF (ukuran CR80 85,6×54 mm: depan & belakang).
   - Route publik:
     - `/` (katalog publik: cari judul/pengarang/ISBN + cek ketersediaan).
     - `/c/{qr_token}` (detail publik buku, rak, status tersedia/dipinjam; detail peminjam hanya muncul jika login petugas/admin).
     - `/m/{qr_token}` (validasi kartu publik tanpa membocorkan data pribadi jika tidak login).

### Pengujian Fase 2
- **Kasus uji #9:** scan barcode dan QR eksemplar yang sama merujuk ke eksemplar yang sama.
- **Kasus uji #10:** `/m/{qr_token}` oleh pengunjung anonim tidak menampilkan data pribadi anggota.
- **Kasus uji #11:** eksemplar yang di-soft-delete / berstatus `dihapus` ditolak pada lookup transaksi.
- **Kasus uji #23:** anggota/buku yang di-soft-delete tidak muncul di pencarian aktif.

---

## Fase 3 — Kalender Hari Kerja, Transaksi Inti & Denda (MVP)

**Tujuan:** Menyelesaikan alur sirkulasi inti (pinjam, kembali, hitung jatuh tempo berbasis hari libur/tutup, hitung denda snapshot) sehingga sistem siap dipakai operasional harian.

### Ruang Lingkup Teknis
1. **Migrasi & Model**
   - `holidays` (`date` unique, `name`, `type`, `source`).
   - `loans` (`member_id`, `user_id`, `loan_date`, `created_at`).
   - `loan_items` (`loan_id`, `copy_id`, `due_date`, `due_date_original`, `adjust_note`, `renew_count`, `returned_at`, `return_status`).
   - `fines` (`loan_item_id`, `member_id`, `late_days`, `rate_applied`, `due_date_ref`, `amount`, `reason`, `status`, `paid_at`, `note`).
   - Enum: `ReturnStatus`, `FineReason`, `FineStatus`, `HolidayType`.
2. **Services Inti**
   - `HolidayService`: cek `isClosedDay(Carbon $date)` (gabungan `library_hours.is_closed` + `holidays.date`), caching per tahun, invalidasi cache saat libur/jam operasional diubah.
   - `DueDateCalculator`: implementasi **Mode A (`geser`)** dan **Mode B (`hari_kerja`)** sesuai aturan 4.3.
   - `LoanService`:
     - Validasi aturan 4.2: anggota `aktif`, belum kedaluwarsa, tidak `suspend`, total denda `belum_bayar` ≤ `max_unpaid_fine`, jumlah pinjaman aktif < `max_loans`, eksemplar `tersedia`, bukan kategori referensi (`is_reference = false`).
     - Bungkus `DB::transaction` + `BookCopy::where(...)->lockForUpdate()->first()` agar tidak terjadi double-loan.
     - Buat `loans` + `loan_items` (`due_date` & `due_date_original`), ubah status & lokasi eksemplar, catat `MovementLogger` (`pinjam`).
   - `FineCalculator`:
     - Hitung `late_days` hanya pada hari buka setelah `due_date` sampai `returned_at`.
     - Batasi denda keterlambatan maksimal sebesar harga buku (jika `price` diisi).
     - Hitung denda `hilang` (`price + biaya admin`) dan `rusak` (input petugas).
   - `ReturnService`:
     - Proses pengembalian per eksemplar (`baik`, `rusak`, `hilang`) dalam `DB::transaction` + `lockForUpdate()`.
     - Simpan baris tetap (snapshot) ke `fines` jika ada denda (`rate_applied`, `late_days`, `due_date_ref`).
     - Fitur bayar denda langsung saat kembali, bayar sebagian/lunas di menu Denda, dan pembebasan denda (`dibebaskan`, wajib alasan, tercatat di `activity_logs`).
     - Update status eksemplar & catat `MovementLogger` (`kembali` / `hilang` / `perbaikan`).
3. **UI & Halaman**
   - CRUD Hari Libur (`/admin/holidays`).
   - Layar Transaksi Peminjaman (scan kartu → tampil kuota & peringatan → scan beruntun barcode eksemplar → simpan & cetak bukti pinjam PDF).
   - Layar Transaksi Pengembalian (scan barcode eksemplar → tampil perkiraan keterlambatan & denda → pilih kondisi → proses & bayar denda).
   - Halaman Daftar Pinjaman Aktif & Terlambat, serta Manajemen Denda (`/admin/fines`).
   - Dashboard Petugas: metrik dipinjam hari ini, jatuh tempo hari ini, terlambat, total denda belum lunas.

### Pengujian Fase 3
- **Unit Test:** `DueDateCalculator` & `FineCalculator` (kasus uji **#1** Minggu, **#2** libur beruntun, **#3** denda hanya hari buka, **#7** kembali tepat waktu = Rp0, **#24** hari tutup per hari di `library_hours`).
- **Feature Test:** kasus uji **#4** batas kuota, **#6** denda di atas batas, **#8** buku hilang, **#13** ubah tarif tidak mengubah denda lama.
- **Concurrency Test:** dua request meminjam eksemplar yang sama bersamaan → hanya satu berhasil.

> **Milestone MVP:** Pada akhir Fase 3, sistem sudah dapat dipakai untuk operasional perpustakaan sehari-hari secara penuh untuk katalog, anggota, pinjam, kembali, hari libur, denda, dan barcode/QR.

---

## Fase 4 — PWA & Scan Kamera Browser

**Tujuan:** Membuat aplikasi dapat dipasang di desktop petugas & HP, aset statis ter-cache cepat, dan scan barcode/QR berjalan langsung lewat kamera browser.

### Paket Tambahan
- `vite-plugin-pwa` (npm)
- `html5-qrcode` (npm)

### Ruang Lingkup Teknis
1. **Konfigurasi PWA**
   - `public/manifest.webmanifest` (nama aplikasi, `short_name`, ikon 192×192 & 512×512 termasuk maskable, `display: standalone`, `start_url`).
   - Service Worker via `vite-plugin-pwa` (Workbox):
     - Aset statis (`css`, `js`, font, ikon): `CacheFirst`.
     - Katalog publik (`/`): `NetworkFirst` dengan fallback cache.
     - Halaman `/offline`: ditampilkan saat koneksi putus; transaksi pinjam/kembali/denda/reservasi tetap mewajibkan koneksi online.
     - Prompt pembaruan versi ("Versi baru tersedia, muat ulang") & tombol "Pasang aplikasi" (`beforeinstallprompt`).
2. **Integrasi Scan Kamera**
   - Komponen Blade + Alpine reusable `<x-scanner-input>` yang mendukung dua mode input: pemindai USB (autofokus + Enter) dan kamera HP/webcam via `html5-qrcode`.
   - Pasang komponen di layar Peminjaman, Pengembalian, dan Lookup Eksemplar.

### Pengujian Fase 4
- Verifikasi build `npm run build` menghasilkan manifest dan service worker tanpa error.
- Verifikasi di browser (DevTools Application tab): manifest valid, service worker aktif, `/offline` tampil saat offline.

---

## Fase 5 — Perpanjangan, Reservasi, Sanksi Bertahap, Libur Mendadak & Job Otomatis

**Tujuan:** Menambahkan aturan siklus hidup lanjutan, otomasi harian, dan notifikasi agar manajemen antrean dan kedisiplinan berjalan otomatis.

### Ruang Lingkup Teknis
1. **Migrasi & Model**
   - `reservations` (`member_id`, `book_id`, `reserved_at`, `hold_until`, `status`).
   - `member_sanctions` (`member_id`, `type`, `reason`, `start_date`, `end_date`, `auto_generated`, `status`, `created_by`, `created_at`).
   - Enum: `ReservationStatus`, `SanctionType`, `SanctionStatus`.
2. **Perpanjangan (`RenewalService`)**
   - Validasi aturan 4.5: belum jatuh tempo, tidak ada antrean reservasi untuk judul tersebut, `renew_count < max_renewals`, anggota tidak `suspend`.
   - Hitung `due_date` baru dari `tanggal_perpanjang` atau `jatuh_tempo_lama` (sesuai `library_settings.renew_base`), naikkan `renew_count`, catat di `activity_logs`.
3. **Reservasi (`ReservationService`) & Integrasi ke `ReturnService`**
   - Anggota/petugas hanya bisa reservasi jika seluruh eksemplar aktif judul tersebut sedang tidak `tersedia`.
   - Saat eksemplar dikembalikan dalam kondisi `baik` dan ada reservasi berstatus `antre` (urutan FIFO):
     - Eksemplar diubah menjadi `status = ditahan`, `location = ditahan`, catat `MovementLogger` (`tahan_reservasi`).
     - Reservasi teratas berubah menjadi `siap_diambil` dengan `hold_until` = `reservation_hold_days` hari buka ke depan; kirim notifikasi ke pemesan.
   - Aksi ambil buku reservasi (konversi ke `LoanService`), batalkan reservasi, dan hanguskan reservasi.
4. **Sanksi Bertahap (`SanctionService`)**
   - Hitung keterlambatan dalam `late_strike_window_days` hari terakhir (default 90 hari):
     - 1–2 kali terlambat → buat sanksi `peringatan` (tampil di layar transaksi & kirim notifikasi).
     - ≥ `late_strike_limit` (default 3) → buat sanksi `suspend`, set `members.status = 'suspend'` dan `suspended_until = today + suspend_days`.
   - Saat `suspend`, `LoanService` menolak peminjaman, namun `ReturnService` dan pembayaran denda tetap diizinkan.
   - Admin/petugas dapat mencabut sanksi (`status = 'dicabut'`), wajib mengisi alasan, tercatat di `activity_logs`.
5. **Libur Mendadak & Hitung Ulang Jatuh Tempo**
   - Pada `HolidayService`: endpoint/pratinjau (`POST /admin/holidays/preview`) menghitung pinjaman aktif yang jatuh temponya belum lewat sebelum libur ditambahkan dan kini terdampak.
   - Saat disimpan (jika `recalc_due_on_holiday = '1'`): geser `loan_items.due_date` memakai `DueDateCalculator`, pertahankan `due_date_original`, isi `adjust_note`, catat di `activity_logs`, kirim notifikasi ke anggota terdampak. Pinjaman yang sudah terlambat sebelum libur baru tidak digeser otomatis.
6. **Job Otomatis Harian (`routes/console.php`) & Notifikasi**
   - Notifikasi Laravel (`Mail` / adapter WhatsApp):
     - Pengingat jatuh tempo H-1.
     - Pemberitahuan terlambat.
     - Reservasi siap diambil.
     - Pergeseran jatuh tempo akibat libur mendadak.
     - Peringatan/suspend sanksi & pengingat masa aktif kartu H-30.
   - Scheduled commands harian:
     - Kirim pengingat H-1 jatuh tempo & H-30 keanggotaan.
     - Hanguskan reservasi `siap_diambil` yang melewati `hold_until` (lanjutkan tahan untuk antrean berikutnya jika ada, atau kembalikan status eksemplar ke `tersedia`).
     - Nonaktifkan keanggotaan yang melewati `expired_at`.
     - Hitung sanksi bertahap & aktifkan kembali anggota yang melewati `suspended_until`.
     - Pengingat akhir tahun untuk impor libur nasional tahun berikutnya.
     - Job backup database harian otomatis.

### Pengujian Fase 5
- **Kasus uji #5:** buku yang memiliki reservasi aktif ditolak saat hendak diperpanjang.
- **Kasus uji #14:** 3 kali terlambat dalam 90 hari → otomatis suspend 7 hari; tidak bisa pinjam, masih bisa kembali & bayar denda.
- **Kasus uji #15:** suspend berakhir saat `suspended_until` lewat oleh job harian.
- **Kasus uji #16 & #17:** tambah libur baru menggeser pinjaman aktif yang terdampak (`due_date_original` tetap), tetapi tidak menggeser yang sudah terlambat.

---

## Fase 6 — Fitur Operasional Lanjutan

**Tujuan:** Melengkapi seluruh modul operasional perpustakaan sekolah/kampus/umum di luar sirkulasi reguler.

### Paket Tambahan
- `maatwebsite/excel` (impor & ekspor Excel/CSV)

### Ruang Lingkup Teknis
1. **Kunjungan / Absensi Pengunjung**
   - Migrasi `visits` (`member_id`, `visitor_name`, `visited_at`, `purpose`, `method`).
   - Layar kiosk scan di pintu masuk (QR/barcode via USB atau kamera) + form tamu manual.
   - Deduplikasi: maksimal 1 kunjungan tercatat per anggota dalam 30 menit.
   - Tetap mencatat kunjungan anggota `suspend`/`kedaluwarsa` sambil menampilkan peringatan di layar.
2. **Usulan Pengadaan Buku**
   - Migrasi `purchase_requests` (`member_id`, `title`, `author`, `publisher`, `isbn`, `reason`, `status`, `processed_by`, `note`, `book_id`, `requested_at`).
   - Deteksi duplikasi judul/ISBN yang sudah ada di katalog saat usulan dibuat.
   - Alur status (`baru` → `dipertimbangkan` → `disetujui` → `dibeli` / `ditolak`) + penautan ke `book_id` & notifikasi ke pengusul.
3. **Peminjaman Massal (Kelas/Kelompok)**
   - Dukungan anggota kelompok (`is_group = true`, `contact_person`) dengan batas pinjam besar.
   - Layar scan beruntun banyak eksemplar dalam satu transaksi `loans` + dukungan pengembalian sebagian (`partial return`).
4. **Stok Opname**
   - Sesi scan rak menggunakan `<x-scanner-input>`: bandingkan eksemplar terscan di rak target terhadap data `book_copies.shelf_id` & `location`.
   - Tandai buku salah rak (opsi catat `pindah_rak`) dan buku tidak ditemukan (opsi catat `hilang`) ke `book_movements`.
5. **Impor/Ekspor Excel & Kenaikan Kelas / Tahun Ajaran**
   - Migrasi `import_logs` (`type`, `file_name`, `total_rows`, `success_rows`, `failed_rows`, `error_detail`, `user_id`, `created_at`).
   - `ImportService`: unggah Excel/CSV (`anggota`, `buku`, `libur`, `pinjaman_berjalan`) → validasi semua baris → pratinjau valid vs gagal → simpan hanya baris valid, catat di `import_logs`, unduh baris gagal.
   - Ekspor Excel/CSV untuk semua data master & transaksi.
   - Fitur **Kenaikan Kelas / Tahun Ajaran**: pilih kelompok kelas/angkatan, perbarui `class_name`, `academic_year`, `expired_at`, atau luluskan (`nonaktif`); blokir penonaktifan jika masih ada pinjaman/denda aktif; simpan batch log untuk dukungan **undo** selama belum ada transaksi baru.

### Pengujian Fase 6
- **Kasus uji #12:** stok opname mendeteksi buku salah rak dan tidak terscan.
- **Kasus uji #18:** peminjaman massal 30 buku dan pengembalian sebagian.
- **Kasus uji #19:** scan kunjungan dua kali dalam 30 menit hanya mencatat satu baris.
- **Kasus uji #20:** impor Excel dengan baris invalid menyimpan baris valid dan melampirkan detail baris gagal.
- **Kasus uji #21:** kenaikan kelas menolak menonaktifkan anggota yang masih punya pinjaman atau denda.
- **Kasus uji #22:** usulan buku dengan judul/ISBN yang sudah ada menampilkan peringatan.

---

## Fase 7 — Laporan Lengkap & Portal Anggota

**Tujuan:** Menyediakan pelaporan manajerial lengkap dan layanan mandiri anggota lewat portal.

### Ruang Lingkup Teknis
1. **Modul Laporan (`/admin/reports`) — 13 Laporan (Bagian 9)**
   1. Peminjaman per periode (harian/bulanan).
   2. Buku paling sering dipinjam.
   3. Anggota paling aktif.
   4. Daftar keterlambatan dan denda tertunggak.
   5. Pendapatan denda per periode.
   6. Stok buku dan buku rusak/hilang.
   7. Anggota baru dan keanggotaan yang akan habis.
   8. Kunjungan (per hari, jam ramai, kelas/jenis anggota).
   9. Sanksi (peringatan/suspend dan sebabnya).
   10. Pengadaan (usulan terbanyak, antrean reservasi terpanjang, status pembelian, pencarian nihil).
   11. Peminjaman massal per kelas/kelompok.
   12. Riwayat impor dan perubahan jatuh tempo akibat libur mendadak.
   13. Rekap kartu pergerakan (hilang, ditemukan, pindah rak per periode).
   - Setiap laporan mendukung filter tanggal dan ekspor **PDF** (`dompdf`) serta **Excel** (`maatwebsite/excel`).
2. **Portal Anggota (`/portal/...`)** *(opsional sesuai keputusan)*
   - Dashboard anggota: ringkasan pinjaman aktif, jatuh tempo terdekat, denda, status sanksi.
   - Katalog & pencarian buku + tombol buat reservasi (`ReservationService`).
   - Pinjaman saya + tombol ajukan perpanjangan mandiri (`RenewalService`).
   - Riwayat pinjam & daftar denda.
   - Kartu anggota digital (menampilkan `member_code` & QR `/m/{qr_token}`).
   - Form usulan pengadaan buku & pantau statusnya.

### Pengujian Fase 7
- Seluruh 13 laporan menghasilkan data akurat dan file ekspor PDF/Excel valid.
- Anggota hanya bisa melihat pinjaman, denda, reservasi, dan usulan miliknya sendiri (Policy check).

---

## Fase 8 — Migrasi Data, Uji Paralel & Go-Live

**Tujuan:** Memastikan transisi mulus dari pencatatan lama ke sistem baru dengan keandalan produksi.

### Tugas
1. **Uji Skala & Migrasi Data Awal**
   - Siapkan template dan impor 100–200 buku + data anggota awal + pinjaman berjalan (jika berasal dari buku tulis/Excel).
   - Impor kalender libur nasional tahun berjalan.
   - Simulasikan transaksi sirkulasi minimal 1 minggu (pinjam, kembali, perpanjang, denda, reservasi, cetak label/kartu).
2. **Uji Paralel**
   - Jalankan sistem baru berdampingan dengan catatan lama selama 1–2 minggu hingga saldo stok dan pinjaman cocok.
3. **Kesiapan Produksi (Deploy Checklist)**
   - Pastikan **HTTPS aktif** (wajib untuk Service Worker PWA dan akses kamera `html5-qrcode`).
   - Konfigurasi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`).
   - Jalankan `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`, `npm run build`.
   - Aktifkan cron scheduler: `* * * * * php artisan schedule:run >> /dev/null 2>&1`.
   - Aktifkan queue worker persisten (Supervisor/systemd) untuk pengiriman notifikasi dan job berat.
   - Verifikasi backup database harian tersimpan di lokasi terpisah dan lakukan 1 kali uji restore (pemulihan).
   - Pelatihan singkat admin & petugas (alur scan USB/HP, stok opname, penyesuaian libur mendadak, pencabutan sanksi).

---

## Matriks Pemetaan 24 Kasus Uji (Bagian 14)

| Fase | Nomor Kasus Uji yang Diverifikasi |
|---|---|
| **Fase 2** | #9, #10, #11, #23 |
| **Fase 3** | #1, #2, #3, #4, #6, #7, #8, #13, #24 (+ uji konkurensi pinjam) |
| **Fase 5** | #5, #14, #15, #16, #17 |
| **Fase 6** | #12, #18, #19, #20, #21, #22 |
| **Fase 1 & 7** | Uji otorisasi peran (`/admin` vs `/portal`), ekspor 13 laporan |
