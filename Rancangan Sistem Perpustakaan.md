# Rancangan Sistem Manajemen Perpustakaan

## 1. Ringkasan

Sistem untuk mengelola operasional perpustakaan: data anggota, katalog buku, peminjaman dan pengembalian, durasi pinjam, hari libur, denda, perpanjangan, reservasi, dan laporan.

**Asumsi yang dipakai** (bisa diubah): semua fitur lanjutan (denda, perpanjangan, reservasi, laporan, login petugas) dimasukkan. Teknologi yang dipilih: **Laravel + Laravel Breeze (Blade + Alpine) + MySQL/MariaDB + PWA**, rincian di bagian 16.

## 2. Peran Pengguna

| Peran | Hak akses |
|---|---|
| Admin | Semua fitur, kelola petugas, pengaturan aturan, hari libur |
| Petugas | Kelola buku, anggota, transaksi pinjam/kembali, denda, laporan |
| Anggota | Lihat katalog, cek pinjaman sendiri, perpanjang, reservasi (opsional portal anggota) |

## 3. Modul Utama

1. **Autentikasi & Pengguna**: login, logout, ganti password, manajemen petugas.
2. **Anggota**: pendaftaran, kartu anggota, masa berlaku, status aktif/suspend.
3. **Katalog Buku**: judul, pengarang, penerbit, ISBN, kategori, rak, eksemplar.
4. **Peminjaman**: pinjam, kembali, perpanjang, hitung jatuh tempo.
5. **Hari Libur & Kalender**: libur nasional, libur perpustakaan, hari tutup mingguan.
6. **Denda**: hitung otomatis, pembayaran, pembebasan denda.
7. **Reservasi**: antrean buku yang sedang dipinjam.
8. **Laporan & Dashboard**.
9. **Pengaturan**: aturan per jenis anggota, tarif denda, batas pinjam.

## 4. Aturan Bisnis

### 4.1 Jenis anggota dan aturan pinjam (contoh, bisa diatur di Pengaturan)

| Jenis anggota | Maks. buku | Durasi pinjam | Maks. perpanjangan | Denda/hari |
|---|---|---|---|---|
| Siswa/Mahasiswa | 3 | 7 hari | 1 kali | Rp1.000 |
| Guru/Dosen | 5 | 14 hari | 2 kali | Rp1.000 |
| Umum | 2 | 7 hari | 1 kali | Rp2.000 |

### 4.2 Aturan peminjaman

- Anggota harus berstatus **aktif** dan masa berlaku keanggotaan belum habis.
- Anggota tidak boleh punya denda belum lunas melebihi batas (contoh: Rp10.000).
- Anggota tidak boleh melebihi batas jumlah buku yang sedang dipinjam.
- Eksemplar buku harus berstatus **tersedia** (bukan dipinjam, rusak, hilang, atau direservasi orang lain).
- Buku kategori "Referensi" tidak boleh dibawa pulang.

### 4.3 Perhitungan jatuh tempo dengan hari libur

Jatuh tempo dihitung dari **hari kerja perpustakaan**, bukan hari kalender biasa:

1. Mulai dari tanggal pinjam, tambahkan durasi pinjam (hari).
2. Jika tanggal jatuh tempo jatuh pada **hari tutup** (misalnya Minggu) atau **hari libur**, geser ke **hari buka berikutnya**.

Alternatif (pilih satu lewat pengaturan):
- **Mode A: Geser jatuh tempo.** Durasi tetap hari kalender, jika jatuh di hari libur maka geser ke hari buka berikutnya. (Default, paling sederhana.)
- **Mode B: Hitung hari kerja saja.** Hari libur tidak dihitung sebagai bagian durasi sama sekali.

Pseudocode Mode A:

```
fungsi hitung_jatuh_tempo(tanggal_pinjam, durasi_hari):
    jatuh_tempo = tanggal_pinjam + durasi_hari
    selama hari_tutup(jatuh_tempo) atau hari_libur(jatuh_tempo):
        jatuh_tempo = jatuh_tempo + 1 hari
    kembalikan jatuh_tempo
```

### 4.4 Perhitungan denda

- Denda dihitung per hari keterlambatan **hanya untuk hari buka** (hari libur dan hari tutup tidak dihitung).
- Denda = jumlah hari terlambat × tarif denda per hari × jumlah buku.
- Denda dibatasi maksimal (contoh: tidak lebih dari harga buku).
- Buku hilang: denda = harga buku + biaya administrasi.
- Buku rusak: denda ditentukan petugas.

```
fungsi hitung_denda(jatuh_tempo, tanggal_kembali, tarif):
    hari_terlambat = 0
    untuk setiap tanggal dari (jatuh_tempo + 1) sampai tanggal_kembali:
        jika bukan hari_tutup(tanggal) dan bukan hari_libur(tanggal):
            hari_terlambat += 1
    kembalikan hari_terlambat × tarif
```

### 4.5 Perpanjangan

- Hanya boleh jika buku belum jatuh tempo (atau toleransi 0 hari).
- Tidak boleh jika buku sedang direservasi anggota lain.
- Tidak boleh melebihi batas perpanjangan per jenis anggota.
- Jatuh tempo baru dihitung dari tanggal perpanjangan (atau dari jatuh tempo lama, sesuai pengaturan) memakai aturan 4.3.

### 4.6 Reservasi

- Hanya untuk buku yang semua eksemplarnya sedang dipinjam.
- Antrean berdasarkan urutan waktu (FIFO).
- Saat buku dikembalikan, eksemplar ditahan untuk antrean pertama selama 2 hari buka. Jika tidak diambil, reservasi hangus dan lanjut ke antrean berikutnya.

### 4.7 Denda tersimpan (snapshot)

Denda dicatat sebagai baris tetap di tabel `fines` **saat buku dikembalikan** (lengkap dengan `rate_applied`, `late_days`, dan `due_date_ref`). Denda tidak dihitung ulang setiap dibuka, sehingga perubahan tarif di kemudian hari tidak mengubah denda lama. Sebelum buku dikembalikan, denda berjalan hanya ditampilkan sebagai perkiraan.

### 4.8 Sanksi bertahap

Selain denda uang, sistem memberi sanksi otomatis:

| Kondisi | Sanksi |
|---|---|
| Terlambat 1 sampai 2 kali dalam 90 hari | Peringatan (tampil di layar transaksi dan dikirim lewat notifikasi) |
| Terlambat 3 kali dalam 90 hari (angka bisa diatur) | Suspend 7 hari: tidak bisa meminjam, masih bisa mengembalikan dan bayar denda |
| Pelanggaran berulang setelah suspend | Suspend lebih lama, keputusan petugas/admin |

- Hitungan keterlambatan diambil dari `loan_items` yang dikembalikan lewat jatuh tempo (hanya hari buka).
- Sanksi tercatat di `member_sanctions` dengan `suspended_until` di tabel anggota.
- Admin dapat mencabut sanksi (wajib mengisi alasan, tercatat di log).

### 4.9 Peminjaman massal (kelas/kelompok)

- Kelompok didaftarkan sebagai anggota dengan `is_group = TRUE`, memakai jenis anggota khusus (batas pinjam lebih besar, misalnya 40 buku) dan `contact_person` (wali kelas/guru).
- Satu transaksi dapat berisi banyak eksemplar (scan beruntun). Tanggung jawab keterlambatan dan denda ada pada penanggung jawab kelompok.
- Pengembalian bisa sebagian: buku yang belum kembali tetap tercatat sebagai pinjaman aktif.

### 4.10 Libur mendadak dan hitung ulang jatuh tempo

Jika libur baru ditambahkan (misalnya libur keagamaan yang diumumkan mendadak) padahal ada pinjaman aktif:

1. Sistem mencari pinjaman aktif yang jatuh temponya terdampak (jatuh pada hari libur baru atau pada rangkaian hari tutup yang kini lebih panjang).
2. Jatuh tempo dihitung ulang dengan aturan 4.3.
3. `due_date_original` tetap tersimpan, alasan penyesuaian ditulis di `adjust_note`, dan perubahan dicatat di log.
4. Anggota terdampak menerima pemberitahuan (jika notifikasi aktif).
5. Pinjaman yang sudah lewat jatuh tempo **sebelum** libur ditambahkan tidak diubah, kecuali admin memilih opsi "hapus denda untuk hari tersebut" secara manual.

Petugas melihat pratinjau ("12 pinjaman akan digeser") sebelum menyimpan libur baru.

### 4.11 Jam operasional per hari

- Tabel `library_hours` menyimpan hari buka/tutup dan jam buka-tutup tiap hari (mis. Jumat tutup lebih awal).
- Hari dengan `is_closed = TRUE` diperlakukan sebagai hari tutup pada perhitungan jatuh tempo dan denda.
- Batas pengambilan reservasi dan pengembalian di luar jam buka mengikuti jam ini. Kotak pengembalian (drop box), jika ada, dihitung sebagai pengembalian pada hari buka berikutnya atau sesuai kebijakan yang dipilih admin.

## 5. Desain Database

### 5.1 Diagram relasi (ringkas)

```
users ─┐
       ├─< loans >─ members >─ member_types
       │      │
       │      └─< loan_items >─ book_copies >─ books >─ categories
       │                            │  │
fines >┘ (dari loan_items)          │  └─< book_movements (kartu pergerakan)
                                    └─ shelves (rak)
reservations >─ members, books
holidays, library_hours, library_settings (berdiri sendiri)
member_sanctions, visits, purchase_requests >─ members
import_logs >─ users
```

### 5.2 Skema tabel (SQL generik)

```sql
-- Pengguna sistem (admin & petugas)
CREATE TABLE users (
  id            BIGINT PRIMARY KEY AUTO_INCREMENT,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','petugas') NOT NULL,
  is_active     BOOLEAN DEFAULT TRUE,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Jenis anggota beserta aturan pinjamnya
CREATE TABLE member_types (
  id                BIGINT PRIMARY KEY AUTO_INCREMENT,
  name              VARCHAR(50) NOT NULL,
  max_loans         INT NOT NULL,
  loan_days         INT NOT NULL,
  max_renewals      INT NOT NULL DEFAULT 1,
  fine_per_day      DECIMAL(10,2) NOT NULL,
  membership_months INT NOT NULL DEFAULT 12
);

-- Anggota
CREATE TABLE members (
  id             BIGINT PRIMARY KEY AUTO_INCREMENT,
  member_code    VARCHAR(30) UNIQUE NOT NULL,   -- nomor kartu anggota (isi barcode Code128)
  qr_token       VARCHAR(40) UNIQUE NOT NULL,   -- token acak untuk QR code (bukan data pribadi)
  member_type_id BIGINT NOT NULL REFERENCES member_types(id),
  name           VARCHAR(100) NOT NULL,
  id_number      VARCHAR(30),                   -- NIK/NIS/NIM
  email          VARCHAR(150),
  phone          VARCHAR(20),
  address        TEXT,
  photo_url      VARCHAR(255),
  joined_at      DATE NOT NULL,
  expired_at     DATE NOT NULL,
  status         ENUM('aktif','nonaktif','suspend') DEFAULT 'aktif',
  suspended_until DATE,                         -- akhir masa suspend (sanksi bertahap)
  is_group       BOOLEAN DEFAULT FALSE,         -- TRUE untuk peminjaman massal (kelas/kelompok)
  contact_person VARCHAR(100),                  -- penanggung jawab kelompok (mis. wali kelas)
  class_name     VARCHAR(50),                   -- kelas/jurusan/prodi
  academic_year  VARCHAR(9),                    -- tahun ajaran, contoh 2026/2027
  deleted_at     TIMESTAMP NULL,                -- soft delete: data tidak benar-benar dihapus
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Katalog
CREATE TABLE categories (
  id   BIGINT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  is_reference BOOLEAN DEFAULT FALSE            -- referensi: tidak boleh dipinjam
);

-- Rak / lokasi penyimpanan
CREATE TABLE shelves (
  id          BIGINT PRIMARY KEY AUTO_INCREMENT,
  code        VARCHAR(30) UNIQUE NOT NULL,      -- contoh: R-A1
  name        VARCHAR(100),                     -- contoh: Rak Fiksi Lantai 1
  room        VARCHAR(100),                     -- ruangan/lantai
  note        VARCHAR(255),
  is_active   BOOLEAN DEFAULT TRUE
);

CREATE TABLE books (
  id           BIGINT PRIMARY KEY AUTO_INCREMENT,
  isbn         VARCHAR(20),
  title        VARCHAR(255) NOT NULL,
  author       VARCHAR(150),
  publisher    VARCHAR(150),
  year         INT,
  category_id  BIGINT REFERENCES categories(id),
  price        DECIMAL(12,2),
  description  TEXT,
  cover_url    VARCHAR(255),
  deleted_at   TIMESTAMP NULL                   -- soft delete
);

-- Eksemplar fisik (satu judul bisa banyak eksemplar)
CREATE TABLE book_copies (
  id           BIGINT PRIMARY KEY AUTO_INCREMENT,
  book_id      BIGINT NOT NULL REFERENCES books(id),
  barcode      VARCHAR(40) UNIQUE NOT NULL,     -- isi barcode Code128, contoh: BK-000123-01
  qr_token     VARCHAR(40) UNIQUE NOT NULL,     -- token acak untuk QR code
  deleted_at   TIMESTAMP NULL,                  -- soft delete
  label_printed_at TIMESTAMP,                   -- terakhir kali label dicetak
  shelf_id     BIGINT REFERENCES shelves(id),   -- rak asal / rak tempat buku seharusnya berada
  location     ENUM('di_rak','dipinjam','ditahan','perbaikan','hilang','dihapus') DEFAULT 'di_rak', -- posisi saat ini
  condition_   ENUM('baik','rusak','hilang') DEFAULT 'baik',
  status       ENUM('tersedia','dipinjam','ditahan','nonaktif') DEFAULT 'tersedia'
);

-- Kartu pergerakan buku: riwayat setiap perpindahan eksemplar (ledger, hanya ditambah, tidak diubah)
CREATE TABLE book_movements (
  id            BIGINT PRIMARY KEY AUTO_INCREMENT,
  copy_id       BIGINT NOT NULL REFERENCES book_copies(id),
  moved_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  movement_type ENUM('masuk','pinjam','kembali','tahan_reservasi','pindah_rak',
                     'perbaikan','selesai_perbaikan','hilang','ditemukan','dihapus') NOT NULL,
  from_shelf_id BIGINT REFERENCES shelves(id),  -- rak asal (jika relevan)
  to_shelf_id   BIGINT REFERENCES shelves(id),  -- rak tujuan (jika relevan)
  member_id     BIGINT REFERENCES members(id),  -- peminjam (untuk pinjam/kembali)
  loan_item_id  BIGINT REFERENCES loan_items(id),
  user_id       BIGINT NOT NULL REFERENCES users(id),   -- petugas yang mencatat
  note          VARCHAR(255)
);

-- Transaksi peminjaman
CREATE TABLE loans (
  id          BIGINT PRIMARY KEY AUTO_INCREMENT,
  member_id   BIGINT NOT NULL REFERENCES members(id),
  user_id     BIGINT NOT NULL REFERENCES users(id),   -- petugas
  loan_date   DATE NOT NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE loan_items (
  id             BIGINT PRIMARY KEY AUTO_INCREMENT,
  loan_id        BIGINT NOT NULL REFERENCES loans(id),
  copy_id        BIGINT NOT NULL REFERENCES book_copies(id),
  due_date       DATE NOT NULL,
  due_date_original DATE NOT NULL,              -- jatuh tempo awal (sebelum penyesuaian libur/perpanjangan)
  adjust_note    VARCHAR(255),                  -- alasan penyesuaian, mis. "libur mendadak 2026-12-25"
  renew_count    INT DEFAULT 0,
  returned_at    DATE,
  return_status  ENUM('dipinjam','kembali','hilang','rusak') DEFAULT 'dipinjam'
);

-- Denda
CREATE TABLE fines (
  id            BIGINT PRIMARY KEY AUTO_INCREMENT,
  loan_item_id  BIGINT NOT NULL REFERENCES loan_items(id),
  member_id     BIGINT NOT NULL REFERENCES members(id),
  late_days     INT DEFAULT 0,
  rate_applied  DECIMAL(10,2),                  -- tarif/hari saat denda dibuat (snapshot, tidak berubah walau tarif diganti)
  due_date_ref  DATE,                           -- jatuh tempo yang dipakai saat denda dihitung
  amount        DECIMAL(12,2) NOT NULL,
  reason        ENUM('terlambat','hilang','rusak') NOT NULL,
  status        ENUM('belum_bayar','lunas','dibebaskan') DEFAULT 'belum_bayar',
  paid_at       TIMESTAMP,
  note          VARCHAR(255)
);

-- Reservasi
CREATE TABLE reservations (
  id           BIGINT PRIMARY KEY AUTO_INCREMENT,
  member_id    BIGINT NOT NULL REFERENCES members(id),
  book_id      BIGINT NOT NULL REFERENCES books(id),
  reserved_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  hold_until   DATE,
  status       ENUM('antre','siap_diambil','selesai','hangus','dibatalkan') DEFAULT 'antre'
);

-- Hari libur
CREATE TABLE holidays (
  id         BIGINT PRIMARY KEY AUTO_INCREMENT,
  date       DATE NOT NULL UNIQUE,
  name       VARCHAR(150) NOT NULL,
  type       ENUM('nasional','cuti_bersama','perpustakaan') DEFAULT 'nasional',
  source     ENUM('impor','manual') DEFAULT 'manual'   -- hasil impor tahunan atau diinput petugas
);

-- Jam operasional per hari (0 = Minggu ... 6 = Sabtu)
CREATE TABLE library_hours (
  weekday     TINYINT PRIMARY KEY,
  is_closed   BOOLEAN DEFAULT FALSE,
  open_time   TIME,
  close_time  TIME
);

-- Sanksi bertahap (peringatan / suspend)
CREATE TABLE member_sanctions (
  id            BIGINT PRIMARY KEY AUTO_INCREMENT,
  member_id     BIGINT NOT NULL REFERENCES members(id),
  type          ENUM('peringatan','suspend') NOT NULL,
  reason        VARCHAR(255) NOT NULL,          -- mis. "3 kali terlambat dalam 90 hari"
  start_date    DATE NOT NULL,
  end_date      DATE,
  auto_generated BOOLEAN DEFAULT TRUE,          -- dibuat otomatis oleh sistem atau manual oleh petugas
  status        ENUM('aktif','berakhir','dicabut') DEFAULT 'aktif',
  created_by    BIGINT REFERENCES users(id),
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Kunjungan / absensi pengunjung
CREATE TABLE visits (
  id           BIGINT PRIMARY KEY AUTO_INCREMENT,
  member_id    BIGINT REFERENCES members(id),   -- NULL jika tamu
  visitor_name VARCHAR(100),                    -- diisi jika tamu
  visited_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  purpose      ENUM('baca','pinjam','kembali','lainnya') DEFAULT 'baca',
  method       ENUM('qr','barcode','manual') DEFAULT 'qr'
);

-- Usulan pengadaan buku
CREATE TABLE purchase_requests (
  id            BIGINT PRIMARY KEY AUTO_INCREMENT,
  member_id     BIGINT REFERENCES members(id),
  title         VARCHAR(255) NOT NULL,
  author        VARCHAR(150),
  publisher     VARCHAR(150),
  isbn          VARCHAR(20),
  reason        VARCHAR(255),
  status        ENUM('baru','dipertimbangkan','disetujui','dibeli','ditolak') DEFAULT 'baru',
  processed_by  BIGINT REFERENCES users(id),
  note          VARCHAR(255),
  book_id       BIGINT REFERENCES books(id),    -- terisi setelah buku dibeli dan didaftarkan
  requested_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Riwayat impor/ekspor massal
CREATE TABLE import_logs (
  id            BIGINT PRIMARY KEY AUTO_INCREMENT,
  type          ENUM('anggota','buku','libur','kenaikan_kelas') NOT NULL,
  file_name     VARCHAR(255),
  total_rows    INT,
  success_rows  INT,
  failed_rows   INT,
  error_detail  TEXT,                           -- daftar baris gagal beserta alasannya
  user_id       BIGINT REFERENCES users(id),
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Pengaturan tambahan untuk sanksi dan libur (key_name = value):
--   late_strike_limit      = '3'    (jumlah keterlambatan yang memicu sanksi)
--   late_strike_window_days = '90'  (rentang hari penghitungan keterlambatan)
--   suspend_days           = '7'    (lama suspend otomatis)
--   recalc_due_on_holiday  = '1'    (hitung ulang jatuh tempo saat libur baru ditambahkan)

-- Hari tutup mingguan & pengaturan umum (key-value)
CREATE TABLE library_settings (
  key_name   VARCHAR(50) PRIMARY KEY,
  value      VARCHAR(255) NOT NULL
);
-- Contoh isi:
--   closed_weekdays      = '0'          (0 = Minggu; boleh '0,6'; jika tabel library_hours dipakai, tabel itu yang menentukan hari tutup)
--   due_date_mode        = 'geser'      ('geser' | 'hari_kerja')
--   max_unpaid_fine      = '10000'
--   reservation_hold_days = '2'
--   renew_base           = 'tanggal_perpanjang' ('tanggal_perpanjang' | 'jatuh_tempo_lama')

-- Log aktivitas (audit)
CREATE TABLE activity_logs (
  id         BIGINT PRIMARY KEY AUTO_INCREMENT,
  user_id    BIGINT REFERENCES users(id),
  action     VARCHAR(100) NOT NULL,
  detail     TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### 5.3 Indeks yang disarankan

- `members(member_code)`, `members(name)`
- `books(title)`, `books(isbn)`
- `book_copies(barcode)`, `book_copies(book_id, status)`, `book_copies(shelf_id)`
- `book_movements(copy_id, moved_at)`
- `loan_items(due_date, return_status)` untuk cek keterlambatan
- `holidays(date)`
- `member_sanctions(member_id, status)`
- `visits(visited_at)`, `visits(member_id, visited_at)`
- `fines(member_id, status)`
- Semua query data utama menambahkan syarat `deleted_at IS NULL` (soft delete)

## 6. Alur Proses

### 6.1 Peminjaman

1. Petugas scan/cari kartu anggota.
2. Sistem cek status anggota, masa berlaku, denda tertunggak, dan sisa kuota.
3. Petugas scan barcode eksemplar (bisa beberapa).
4. Sistem validasi tiap eksemplar (tersedia, bukan referensi, tidak ditahan untuk orang lain).
5. Sistem hitung jatuh tempo (aturan 4.3) dan simpan transaksi.
6. Status eksemplar menjadi `dipinjam`.
7. Cetak/kirim bukti pinjam berisi daftar buku dan tanggal jatuh tempo.

### 6.2 Pengembalian

1. Petugas scan barcode eksemplar.
2. Sistem menemukan pinjaman aktif dan menghitung keterlambatan (aturan 4.4).
3. Petugas memilih kondisi: baik / rusak / hilang.
4. Jika ada denda, sistem membuat tagihan; petugas dapat langsung menandai lunas.
5. Jika ada antrean reservasi, eksemplar menjadi `ditahan` dan anggota pertama diberi notifikasi. Jika tidak, menjadi `tersedia`.

### 6.3 Perpanjangan

Validasi (4.5), hitung jatuh tempo baru, naikkan `renew_count`, catat di log.

### 6.4 Reservasi

Anggota/petugas membuat reservasi, masuk antrean. Pengembalian memicu penahanan eksemplar, batas ambil dihitung dengan aturan hari buka. Job harian menghanguskan reservasi yang melewati batas.

### 6.5 Kartu Pergerakan Buku (pelacakan posisi)

Setiap kejadian pada eksemplar otomatis menambah satu baris di `book_movements`, sehingga posisi dan riwayat buku selalu bisa dilacak:

| Kejadian | movement_type | Perubahan `location` | Keterangan |
|---|---|---|---|
| Buku baru didaftarkan | `masuk` | `di_rak` | Isi `to_shelf_id` |
| Dipinjam | `pinjam` | `dipinjam` | Isi `member_id`, `loan_item_id` |
| Dikembalikan | `kembali` | `di_rak` | Isi `to_shelf_id` (rak asal) |
| Ditahan untuk reservasi | `tahan_reservasi` | `ditahan` | Isi `member_id` pemesan |
| Dipindah rak | `pindah_rak` | `di_rak` | Isi `from_shelf_id` dan `to_shelf_id` |
| Dikirim perbaikan / selesai | `perbaikan` / `selesai_perbaikan` | `perbaikan` / `di_rak` | |
| Dilaporkan hilang / ditemukan | `hilang` / `ditemukan` | `hilang` / `di_rak` | |
| Dikeluarkan dari koleksi | `dihapus` | `dihapus` | |

Contoh pertanyaan yang bisa dijawab:
- **Buku ini sekarang di mana?** Lihat `book_copies.location` (dan `shelf_id` untuk rak asalnya, atau `loan_items` untuk peminjamnya).
- **Riwayat perjalanan eksemplar ini?** Ambil semua baris `book_movements` untuk `copy_id` tersebut, urut `moved_at`.
- **Siapa saja yang pernah meminjam?** Filter `movement_type = 'pinjam'`.

Aturan: baris `book_movements` hanya ditambah, tidak diubah atau dihapus. Kolom `location` di `book_copies` adalah "posisi terkini" (salinan dari baris pergerakan terakhir) agar pencarian cepat.

### 6.6 Barcode dan QR Code (buku dan kartu anggota)

Setiap eksemplar buku dan setiap kartu anggota memiliki **barcode** dan **QR code**.

| Objek | Barcode (Code128) berisi | QR code berisi | Dipakai untuk |
|---|---|---|---|
| Eksemplar buku | `barcode` (contoh `BK-000123-01`) | URL `https://domain-perpus/c/{qr_token}` | Barcode: scan cepat pinjam/kembali/stok opname. QR: scan dengan HP, buka detail buku dan riwayat |
| Kartu anggota | `member_code` (contoh `AG-2026-00045`) | URL `https://domain-perpus/m/{qr_token}` | Barcode: scan di meja petugas. QR: identitas anggota di portal/HP, bisa untuk absen kunjungan |

Catatan desain:
- **QR memakai token acak**, bukan nomor anggota atau data pribadi, supaya QR yang terfoto orang lain tidak membocorkan data. Token bisa diganti (rotasi) jika kartu hilang.
- **Barcode tetap pendek dan berpola**, mudah dibaca pemindai USB murah. Pemindai USB bekerja seperti keyboard: hasil scan masuk ke kolom input lalu "Enter".
- Satu endpoint pencarian menerima kedua jenis kode: sistem mencoba cocokkan `barcode`/`member_code` dulu, lalu `qr_token`. Jadi petugas bisa scan salah satunya.
- Saat URL QR dibuka oleh pengunjung biasa (tanpa login), tampil hanya info publik buku (judul, rak, status tersedia/dipinjam). Detail peminjam hanya untuk petugas yang login.
- Anggota yang scan QR kartunya sendiri di portal bisa melihat pinjaman dan denda miliknya.

**Desain label buku** (contoh ukuran 50 × 25 mm, dicetak di printer label):
```
┌─────────────────────────┐
│ ▌▌▌▐▌▌▐▐▌▌▐▌▌   ┌─────┐ │
│ BK-000123-01    │ QR  │ │
│ 813.6 / ABC     │     │ │
│ Rak: R-A1       └─────┘ │
└─────────────────────────┘
 (barcode + nomor panggil + rak + QR)
```

**Desain kartu anggota** (ukuran kartu ID, CR80 85,6 × 54 mm):
- Depan: logo perpustakaan, foto, nama, jenis anggota, nomor anggota, masa berlaku.
- Belakang: barcode `member_code`, QR code, aturan singkat, alamat dan kontak perpustakaan.

**Alur pemakaian**
1. Eksemplar baru didaftarkan, sistem membuat `barcode` dan `qr_token` otomatis.
2. Petugas mencetak label (satuan atau massal) lalu menempelkan ke buku.
3. Anggota baru didaftarkan, sistem membuat `member_code` dan `qr_token`, lalu kartu dicetak.
4. Saat transaksi, petugas scan kartu lalu scan buku. Kolom input otomatis fokus agar scan beruntun lancar.
5. Stok opname: scan semua buku di rak, sistem membandingkan dengan data `shelf_id` dan `location`, lalu menandai buku yang tidak ada atau salah rak (dicatat di kartu pergerakan sebagai `pindah_rak` atau `hilang`).
6. Cetak ulang kartu/label rusak: nilai `barcode` dan `member_code` tetap, `qr_token` boleh diganti jika perlu.

### 6.7 Kunjungan / Absensi Pengunjung

1. Di pintu masuk disediakan pemindai atau tablet/HP dengan layar "Scan Kartu".
2. Anggota scan QR atau barcode kartu, sistem mencatat satu baris di `visits` (maksimal satu kali per anggota dalam rentang tertentu, mis. 30 menit, agar tidak ganda).
3. Anggota berstatus suspend atau kedaluwarsa tetap tercatat berkunjung, tetapi layar menampilkan pemberitahuan.
4. Tamu non-anggota dicatat manual (nama dan keperluan).
5. Data dipakai untuk laporan kunjungan harian, jam ramai, dan akreditasi.

### 6.8 Usulan Pengadaan Buku

1. Anggota atau petugas mengisi usulan (judul, pengarang, alasan). Sistem memberi peringatan jika judul/ISBN sudah ada di katalog.
2. Usulan masuk dengan status `baru`. Petugas mengubah menjadi `dipertimbangkan`, `disetujui`, `dibeli`, atau `ditolak` disertai catatan.
3. Setelah dibeli dan didaftarkan, usulan ditautkan ke `book_id` dan pengusul diberi tahu.
4. Laporan pengadaan menggabungkan tiga sinyal: usulan terbanyak, buku yang sering direservasi (antrean panjang), dan judul yang sering dicari tetapi tidak ada.

### 6.9 Impor Massal, Kenaikan Kelas, dan Migrasi Data

**Impor dari Excel/CSV** (anggota, buku, hari libur):
1. Petugas mengunduh template, mengisi, lalu mengunggah.
2. Sistem memvalidasi semua baris dan menampilkan pratinjau: baris valid, baris bermasalah (kode ganda, kolom kosong, format salah) beserta alasannya.
3. Petugas menyimpan baris yang valid. Hasilnya tercatat di `import_logs`, dan file berisi baris gagal bisa diunduh untuk diperbaiki.
4. Impor anggota otomatis membuat `member_code` dan `qr_token`; impor buku membuat eksemplar dan `barcode`/`qr_token` sesuai jumlah yang diisi.

**Kenaikan kelas / tahun ajaran baru** (untuk sekolah/kampus):
1. Pilih anggota berdasarkan kelas atau angkatan, tentukan kelas/tahun ajaran baru.
2. Perpanjang `expired_at` kartu sekaligus, dan nonaktifkan anggota yang lulus.
3. Anggota yang masih punya pinjaman atau denda ditandai dan tidak bisa dinonaktifkan sebelum diselesaikan.
4. Seluruh proses bisa dibatalkan (undo) selama belum ada transaksi baru.

**Migrasi dari catatan lama (buku tulis/Excel):**
1. Impor data anggota dan buku lebih dulu.
2. Pinjaman yang masih berjalan dimasukkan lewat impor khusus (anggota, barcode buku, tanggal pinjam, jatuh tempo).
3. Jalankan paralel dengan catatan lama selama 1-2 minggu, lalu tutup catatan lama setelah data cocok.

**Ekspor dan backup:** semua daftar (anggota, buku, transaksi, denda, kunjungan) bisa diekspor ke Excel/CSV. Backup lengkap database dijadwalkan otomatis dan bisa diunduh admin.

## 7. Job Otomatis Harian

| Job | Fungsi |
|---|---|
| Pengingat jatuh tempo | Kirim notifikasi (WhatsApp/email) H-1 sebelum jatuh tempo |
| Penanda terlambat | Tandai pinjaman yang lewat jatuh tempo |
| Hanguskan reservasi | Batalkan reservasi siap-ambil yang melewati batas |
| Keanggotaan kedaluwarsa | Ubah status anggota yang masa berlakunya habis |
| Backup database | Cadangan harian otomatis, disimpan di lokasi terpisah, dan uji pemulihan berkala |
| Notifikasi WhatsApp/email | Pengingat H-1 jatuh tempo, pemberitahuan terlambat, reservasi siap diambil, libur mendadak yang menggeser jatuh tempo |
| Hitung sanksi | Hitung keterlambatan per anggota, buat peringatan/suspend otomatis sesuai aturan 4.8 |
| Akhiri sanksi | Aktifkan kembali anggota yang masa suspend-nya sudah lewat |
| Impor libur tahunan | Ingatkan admin di akhir tahun untuk mengimpor kalender libur tahun berikutnya (libur resmi bisa berubah, jadi hasil impor selalu diperiksa petugas) |
| Pengingat keanggotaan | Beri tahu anggota yang kartunya akan habis dalam 30 hari |

## 8. Daftar Halaman / Layar

**Petugas/Admin**
- Login
- Dashboard (buku dipinjam hari ini, jatuh tempo hari ini, terlambat, denda belum lunas)
- Anggota: daftar, tambah/ubah, detail (riwayat pinjam, denda), cetak kartu
- Buku: daftar, tambah/ubah, kelola eksemplar, cetak label barcode
- Cetak Label Buku (barcode + QR, satuan atau massal) dan Cetak Kartu Anggota
- Stok Opname (scan rak untuk mencocokkan data)
- Kunjungan: layar scan di pintu masuk, daftar kunjungan hari ini
- Sanksi: daftar anggota terkena peringatan/suspend, cabut sanksi dengan alasan
- Usulan Pengadaan: daftar usulan, ubah status, tautkan ke buku yang dibeli
- Peminjaman Massal: transaksi untuk kelas/kelompok (scan beruntun)
- Impor/Ekspor: unggah Excel, pratinjau validasi, riwayat impor, unduh data dan backup
- Kenaikan Kelas / Tahun Ajaran: pilih kelompok anggota, naikkan, lihat hasil
- Jam Operasional: atur jam buka dan hari tutup per hari
- Libur: pratinjau dampak ke pinjaman aktif sebelum menyimpan libur baru
- Kategori dan Rak: kelola daftar kategori dan rak
- Kartu Pergerakan: riwayat perpindahan per eksemplar, pindah rak, tandai hilang/perbaikan
- Transaksi: peminjaman, pengembalian, perpanjangan
- Reservasi
- Denda: daftar tagihan, pembayaran, pembebasan
- Hari Libur: kalender, tambah/ubah/hapus, impor libur nasional
- Laporan
- Pengaturan: jenis anggota, tarif denda, hari tutup, mode jatuh tempo
- Pengguna (khusus admin)

**Portal Anggota (opsional)**
- Cari katalog, lihat ketersediaan
- Pinjaman saya, perpanjang, reservasi
- Riwayat dan denda
- Kartu anggota digital (QR di HP) dan status sanksi
- Usulkan buku dan pantau status usulan

## 9. Laporan

1. Laporan peminjaman per periode (harian/bulanan).
2. Buku paling sering dipinjam.
3. Anggota paling aktif.
4. Daftar keterlambatan dan denda tertunggak.
5. Pendapatan denda per periode.
6. Stok buku dan buku rusak/hilang.
7. Anggota baru dan keanggotaan yang akan habis.
8. Kunjungan: per hari, per jam (jam ramai), per kelas/jenis anggota.
9. Sanksi: anggota terkena peringatan/suspend dan sebabnya.
10. Pengadaan: usulan terbanyak, buku dengan antrean reservasi terpanjang, status pembelian.
11. Peminjaman massal per kelas/kelompok.
12. Riwayat impor dan perubahan jatuh tempo akibat libur mendadak.
13. Rekap kartu pergerakan: buku hilang, ditemukan, dan pindah rak per periode.

Format ekspor: PDF dan Excel.

## 10. Rancangan API (jika memakai backend REST)

| Metode | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/auth/login` | Login |
| GET/POST | `/api/members` | Daftar / tambah anggota |
| GET/PUT | `/api/members/{id}` | Detail / ubah anggota |
| GET/POST | `/api/books` | Daftar / tambah buku |
| POST | `/api/books/{id}/copies` | Tambah eksemplar |
| POST | `/api/loans` | Buat peminjaman |
| POST | `/api/loans/return` | Kembalikan buku (barcode) |
| POST | `/api/loan-items/{id}/renew` | Perpanjang |
| GET | `/api/loans/overdue` | Daftar terlambat |
| GET/POST | `/api/reservations` | Reservasi |
| GET/POST | `/api/fines` | Denda |
| POST | `/api/fines/{id}/pay` | Bayar denda |
| GET/POST/DELETE | `/api/holidays` | Kelola hari libur |
| GET | `/api/calendar/due-date?start=&days=` | Simulasi jatuh tempo |
| GET | `/api/reports/{jenis}` | Laporan |
| GET/PUT | `/api/settings` | Pengaturan |
| GET/PUT | `/api/library-hours` | Jam operasional per hari |
| POST | `/api/holidays/preview` | Pratinjau dampak libur baru ke pinjaman aktif |
| POST | `/api/holidays/import` | Impor kalender libur |
| POST | `/api/visits` | Catat kunjungan (scan kartu) |
| GET | `/api/visits/summary` | Ringkasan kunjungan |
| GET/POST | `/api/sanctions` | Daftar / buat sanksi |
| POST | `/api/sanctions/{id}/revoke` | Cabut sanksi (wajib alasan) |
| GET/POST | `/api/purchase-requests` | Usulan pengadaan |
| PUT | `/api/purchase-requests/{id}` | Ubah status usulan |
| POST | `/api/loans/group` | Peminjaman massal |
| POST | `/api/import/{jenis}` | Impor Excel (pratinjau lalu simpan) |
| GET | `/api/export/{jenis}` | Ekspor data |
| POST | `/api/members/promote` | Kenaikan kelas / tahun ajaran |
| POST | `/api/stocktake` | Kirim hasil stok opname |
| GET | `/api/books/copies/{kode}/movements` | Kartu pergerakan eksemplar |

## 11. Rekomendasi Teknologi

| Kebutuhan | Pilihan |
|---|---|
| Backend | Laravel (PHP), atau Django/Flask (Python), atau Node.js Express |
| Database | MySQL/PostgreSQL (SQLite untuk perpustakaan kecil) |
| Frontend | Blade/Inertia, atau React/Vue |
| Barcode & QR | Pemindai USB 1D/2D (berfungsi seperti keyboard), pustaka pembuat Code128 dan QR (mis. JsBarcode/bwip-js, `qrcode`, `python-barcode`, `simplesoftwareio/simple-qrcode`), printer label thermal (opsional) |
| Scan lewat HP | Kamera browser (pustaka html5-qrcode) untuk petugas/stok opname tanpa alat tambahan |
| Notifikasi | Email (SMTP), WhatsApp gateway |
| Cetak | PDF generator untuk kartu anggota dan bukti pinjam |
| Deploy | VPS/hosting dengan backup otomatis |

## 12. Keamanan

- Password di-hash (bcrypt/argon2), tidak disimpan polos.
- Kontrol akses berdasarkan peran.
- Validasi input dan perlindungan dari SQL injection dan XSS.
- QR code hanya berisi token acak (tanpa data pribadi); halaman hasil scan publik hanya menampilkan info buku.
- Log aktivitas untuk semua perubahan data penting (pinjam, kembali, denda, pembebasan denda).
- Backup otomatis harian, disimpan di lokasi terpisah dari server utama, dan uji pemulihan minimal tiap 3 bulan.
- Soft delete untuk anggota, buku, dan eksemplar; hapus permanen hanya oleh admin dan hanya jika tidak punya riwayat.
- Pencabutan sanksi, pembebasan denda, dan perubahan jatuh tempo massal wajib mencatat alasan dan petugas di log.
- Data pribadi anggota dibatasi aksesnya.

## 13. Tahapan Pengerjaan

| Tahap | Isi | Perkiraan |
|---|---|---|
| 1. Fondasi | Login, peran, anggota, buku, eksemplar | 1-2 minggu |
| 2. Transaksi inti | Pinjam, kembali, durasi, hari libur, jatuh tempo | 1-2 minggu |
| 3. Denda & perpanjangan | Hitung denda, pembayaran, perpanjangan | 1 minggu |
| 4. Reservasi, notifikasi & sanksi | Antrean, pengingat WhatsApp/email, sanksi bertahap, libur mendadak | 1-2 minggu |
| 5. Laporan & dashboard | Laporan, ekspor PDF/Excel | 1 minggu |
| 6. Portal anggota & fitur tambahan | Portal, kunjungan, usulan pengadaan, peminjaman massal, kenaikan kelas | 1-2 minggu |
| 7. Migrasi & uji | Impor data lama, uji dengan data nyata, jalan paralel, pelatihan petugas | 1-2 minggu |

**Versi minimum (MVP) yang disarankan lebih dulu:** tahap 1, 2, dan 3 (anggota, buku, pinjam/kembali, jatuh tempo dengan hari libur, denda, barcode/QR). Reservasi, notifikasi, sanksi, kunjungan, dan fitur lain ditambahkan setelah petugas nyaman memakai versi dasar. Sebelum dipakai sungguhan, uji dengan impor 100-200 buku dan beberapa anggota, lalu simulasikan transaksi satu minggu.

## 14. Kasus Uji Penting

1. Jatuh tempo jatuh pada hari Minggu, hasilnya bergeser ke Senin.
2. Jatuh tempo bertepatan dengan libur nasional beruntun (misalnya Lebaran), hasilnya bergeser ke hari buka pertama setelahnya.
3. Denda tidak menghitung hari libur dan hari tutup.
4. Anggota di batas kuota tidak bisa meminjam tambahan.
5. Buku yang direservasi tidak bisa diperpanjang.
6. Anggota dengan denda di atas batas tidak bisa meminjam.
7. Pengembalian tepat pada hari jatuh tempo tidak kena denda.
8. Buku hilang menghasilkan denda sebesar harga buku ditambah biaya administrasi.
9. Scan barcode dan scan QR dari eksemplar yang sama menghasilkan buku yang sama.
10. Scan QR kartu anggota oleh orang tanpa login tidak menampilkan data pribadi.
11. Barcode dan QR eksemplar yang sudah dihapus dari koleksi ditolak saat dipakai transaksi.
12. Stok opname menandai buku yang berada di rak yang salah atau tidak terscan.
13. Tarif denda diubah setelah buku dikembalikan: denda lama tidak berubah.
14. Anggota terlambat 3 kali dalam 90 hari otomatis ter-suspend dan tidak bisa meminjam, tetapi masih bisa mengembalikan buku dan membayar denda.
15. Suspend berakhir pada tanggalnya: status kembali aktif oleh job harian.
16. Libur baru ditambahkan: pinjaman aktif yang terdampak bergeser jatuh temponya, `due_date_original` tetap, dan ada catatan penyesuaian.
17. Pinjaman yang sudah terlambat sebelum libur ditambahkan tidak ikut bergeser otomatis.
18. Peminjaman massal 30 buku untuk satu kelas berhasil dalam satu transaksi, pengembalian sebagian meninggalkan sisa pinjaman aktif.
19. Scan kartu di pintu dua kali dalam 30 menit hanya tercatat satu kunjungan.
20. Impor Excel dengan baris ganda/kosong: baris valid tersimpan, baris gagal tercantum beserta alasannya.
21. Kenaikan kelas menolak menonaktifkan anggota yang masih punya pinjaman atau denda.
22. Usulan buku yang judul/ISBN-nya sudah ada di katalog menampilkan peringatan.
23. Anggota/buku yang di-soft-delete tidak muncul di pencarian, tetapi riwayat transaksi lamanya tetap utuh.
24. Jam operasional Jumat berbeda: hari tutup per hari dihormati dalam perhitungan jatuh tempo.

## 15. Pertanyaan Terbuka (perlu diputuskan)

1. Untuk jatuh tempo, pakai **Mode A (geser)** atau **Mode B (hanya hari kerja)**?
2. Perpustakaan buka hari apa saja (Senin-Jumat, atau termasuk Sabtu)?
3. Apakah perlu portal anggota, atau cukup dikelola petugas?
4. Notifikasi lewat apa (email, WhatsApp)?
5. Apakah satu perpustakaan saja, atau banyak cabang?
6. ~~Teknologi yang akan dipakai~~ **Sudah diputuskan:** Laravel + Breeze (Blade + Alpine) + MySQL/MariaDB + PWA (lihat bagian 16).
7. Untuk sekolah, kampus, atau umum? (menentukan perlu tidaknya kenaikan kelas, tahun ajaran, dan peminjaman massal).
8. Batas sanksi: berapa kali terlambat sebelum suspend, dan berapa lama suspend?
9. Apakah ada kotak pengembalian (drop box) di luar jam buka? Jika ada, pengembalian dihitung pada hari apa?
10. Notifikasi WhatsApp memakai layanan pihak ketiga (berbayar) atau cukup email?
11. Data lama perpustakaan sudah ada dalam bentuk Excel, atau masih buku tulis?

## 16. Rancangan Teknis Laravel + Breeze + PWA

### 16.1 Keputusan teknologi

| Aspek | Pilihan |
|---|---|
| Framework | Laravel (versi stabil terbaru saat proyek dibuat) |
| Autentikasi | Laravel Breeze, stack **Blade + Alpine.js** (Tailwind CSS bawaan Breeze) |
| Database | MySQL/MariaDB |
| PWA | Web App Manifest + Service Worker (Workbox lewat Vite), wajib HTTPS |
| Antrean & jadwal | Queue driver `database`, Laravel Scheduler (satu cron di server) |
| Zona waktu / bahasa | `Asia/Jakarta`, locale `id` |

### 16.2 Paket tambahan yang disarankan

| Kebutuhan | Paket |
|---|---|
| Barcode Code128 | `picqer/php-barcode-generator` |
| QR code | `simplesoftwareio/simple-qrcode` |
| PDF (kartu anggota, label, bukti pinjam, laporan) | `barryvdh/laravel-dompdf` |
| Impor/ekspor Excel | `maatwebsite/excel` |
| Scan kamera di browser | `html5-qrcode` (npm) |
| PWA service worker | `vite-plugin-pwa` (Workbox) |
| Pengujian | Pest atau PHPUnit (bawaan Laravel) |

Peran pengguna cukup memakai kolom `role` (enum: `admin`, `petugas`, `anggota`) dengan Gate/Policy. Paket peran tambahan baru perlu jika aturan akses makin rumit.

### 16.3 Penyesuaian skema untuk Laravel

- Tabel `users` bawaan Breeze dipakai untuk admin, petugas, dan anggota yang punya akun portal. Tambahkan kolom `role`, `is_active`.
- Tabel `members` diberi `user_id` (nullable, unik) untuk menautkan anggota ke akun portal.
- Model `Member`, `Book`, `BookCopy` memakai trait `SoftDeletes` (kolom `deleted_at` sudah ada di skema).
- Kolom enum boleh diganti `string` + PHP Enum (backed enum) agar mudah diubah tanpa migrasi enum yang rumit di MySQL.
- `book_movements` bersifat append-only: model dibuat tanpa `update`/`delete` (blokir lewat model event) dan hanya ditulis lewat `MovementLogger`.
- Indeks unik: `book_copies.barcode`, `book_copies.qr_token`, `members.member_code`, `members.qr_token`, `holidays.date`.

Urutan migrasi:
1. users (tambah kolom), member_types, members
2. categories, shelves, books, book_copies
3. loans, loan_items, book_movements
4. fines, reservations
5. holidays, library_hours, library_settings
6. member_sanctions, visits, purchase_requests, import_logs, activity_logs

### 16.4 Struktur kode

```
app/
  Enums/            LoanStatus, CopyLocation, MovementType, FineStatus, SanctionType, Role
  Models/           User, Member, MemberType, Category, Shelf, Book, BookCopy, BookMovement,
                    Loan, LoanItem, Fine, Reservation, Holiday, LibraryHour, Setting,
                    MemberSanction, Visit, PurchaseRequest, ImportLog, ActivityLog
  Services/
    DueDateCalculator.php     // aturan 4.3 (Mode A / Mode B), memakai HolidayService
    FineCalculator.php        // aturan 4.4 dan 4.7 (snapshot)
    HolidayService.php        // cek hari buka/libur, cache per tahun, pratinjau dampak libur baru
    LoanService.php           // validasi (4.2) + buat peminjaman + MovementLogger
    ReturnService.php         // pengembalian, denda, tahan reservasi
    RenewalService.php        // aturan 4.5
    ReservationService.php    // aturan 4.6
    SanctionService.php       // aturan 4.8
    MovementLogger.php        // tulis kartu pergerakan + update book_copies.location
    CodeGenerator.php         // barcode, member_code, qr_token
    ImportService.php         // impor Excel dengan pratinjau
  Http/Controllers/ ...       // tipis: validasi (Form Request) lalu panggil Service
  Policies/                   // akses per peran
  Console/ atau routes/console.php   // job terjadwal (bagian 7)
  Notifications/              // jatuh tempo, terlambat, reservasi siap, sanksi
resources/views/              // Blade + komponen Alpine
database/seeders/             // jenis anggota, jam operasional, kategori contoh, akun admin
tests/Feature, tests/Unit     // kasus uji bagian 14
```

Prinsip: logika bisnis ada di Service, bukan di Controller. Semua operasi pinjam/kembali dibungkus `DB::transaction` dan mengunci eksemplar dengan `lockForUpdate()` agar buku yang sama tidak bisa dipinjam dua kali bersamaan.

### 16.5 Route utama (ringkas)

| Grup | Prefix | Akses |
|---|---|---|
| Publik | `/`, `/c/{qr_token}`, `/m/{qr_token}` | Katalog dan info buku publik (tanpa data pribadi) |
| Auth Breeze | `/login`, `/logout`, `/profile` | Semua pengguna |
| Petugas/Admin | `/admin/...` | Anggota, buku, eksemplar, transaksi, denda, reservasi, kunjungan, laporan, impor/ekspor |
| Khusus admin | `/admin/settings`, `/admin/users`, `/admin/holidays`, `/admin/hours` | Pengaturan, pengguna, libur, jam operasional |
| Portal anggota | `/portal/...` | Pinjaman saya, perpanjang, reservasi, kartu digital, usulan buku |
| API internal (JSON) | `/admin/api/...` | Pencarian barcode/QR cepat, simulasi jatuh tempo, pratinjau libur |

Endpoint pada bagian 10 diterjemahkan menjadi route web + endpoint JSON kecil untuk kebutuhan scan, bukan API terpisah.

### 16.6 Rencana PWA

**Tujuan:** aplikasi bisa dipasang di HP/komputer petugas dan anggota, terasa seperti aplikasi, dan scan kamera berjalan lancar.

1. **Manifest** (`manifest.webmanifest`): nama, `short_name`, ikon 192/512 px (termasuk maskable), `start_url`, `display: standalone`, warna tema.
2. **Service worker** (Workbox lewat `vite-plugin-pwa`):
   - Cache aset statis (CSS, JS, font, ikon) dengan strategi cache-first.
   - Halaman katalog publik: network-first dengan cadangan cache.
   - **Halaman offline** sederhana saat tidak ada koneksi.
   - Pembaruan versi: tampilkan notifikasi "Versi baru tersedia, muat ulang".
3. **Wajib HTTPS** (juga syarat akses kamera untuk scan QR).
4. **Tombol "Pasang aplikasi"** di layar (menangkap event `beforeinstallprompt`).
5. **Keputusan penting: transaksi tidak dilakukan offline.** Pinjam, kembali, denda, dan reservasi butuh data terkini (stok, jatuh tempo, sanksi). Mode offline untuk transaksi berisiko menghasilkan data ganda atau konflik, jadi pada versi awal PWA hanya menyimpan aset dan menampilkan halaman offline. Antrean transaksi offline bisa dipertimbangkan nanti.
6. **Scan:** petugas memakai pemindai USB atau kamera HP lewat `html5-qrcode`; anggota memakai QR kartu digital di HP.
7. **Notifikasi:** tahap awal lewat WhatsApp/email. Web push bisa ditambahkan belakangan (perlu izin dan konfigurasi tambahan, dukungan di iOS terbatas).
8. **Tampilan responsif:** layar petugas (meja) dan layar anggota (HP) dirancang dengan prinsip mobile-first memakai Tailwind.

### 16.7 Pengujian

- **Unit test** untuk `DueDateCalculator` dan `FineCalculator` (kasus Minggu, libur beruntun, Mode A/B, hari tutup per hari).
- **Feature test** untuk alur pinjam, kembali, perpanjang, reservasi, sanksi, dan libur mendadak sesuai 24 kasus uji bagian 14.
- Test konkurensi sederhana: dua permintaan meminjam eksemplar yang sama, hanya satu yang berhasil.
- Test akses per peran (anggota tidak bisa membuka `/admin`).

### 16.8 Deploy

- Server dengan PHP, MySQL/MariaDB, Composer, Node (untuk build aset), dan HTTPS (mis. Let's Encrypt).
- Satu entri cron: `* * * * * php artisan schedule:run`.
- Worker antrean berjalan terus (Supervisor atau sejenisnya) untuk notifikasi.
- `.env` tidak masuk repositori; backup database harian dan uji pemulihan berkala.

### 16.9 Urutan pembuatan kode (mengikuti tahapan bagian 13)

1. Inisialisasi proyek, Breeze, peran, seeder dasar, tampilan layout admin.
2. CRUD anggota, kategori, rak, buku, eksemplar, `CodeGenerator`, cetak label dan kartu.
3. `HolidayService`, `DueDateCalculator`, `LoanService`, `ReturnService`, `FineCalculator`, kartu pergerakan.
4. PWA (manifest, service worker, halaman offline, tombol pasang).
5. Perpanjangan, reservasi, sanksi, notifikasi terjadwal.
6. Laporan, kunjungan, usulan pengadaan, peminjaman massal, impor/ekspor, kenaikan kelas, portal anggota.
