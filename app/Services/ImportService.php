<?php

namespace App\Services;

use App\Enums\HolidaySource;
use App\Enums\HolidayType;
use App\Enums\ImportType;
use App\Enums\MemberStatus;
use App\Enums\MovementType;
use App\Enums\ReturnStatus;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Holiday;
use App\Models\ImportLog;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\Shelf;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class ImportService
{
    public function __construct(
        private readonly CodeGenerator $codeGenerator,
        private readonly MovementLogger $movementLogger,
        private readonly HolidayService $holidayService,
    ) {}

    /**
     * Validate every uploaded row and classify it as valid or failed.
     *
     * @param  iterable<int, array<string, mixed>|Collection<string, mixed>>  $rows
     * @return array{type: ImportType, rows: array<int, array{row: int, data: array<string, string>, errors: array<int, string>}>, total: int, valid: int, failed: int}
     */
    public function validate(ImportType $type, iterable $rows): array
    {
        $context = $this->buildLookupContext();
        $seenHolidayDates = [];
        $seenCopyIds = [];
        $results = [];
        $index = 0;

        foreach ($rows as $rawRow) {
            $index++;
            $data = $this->normalizeRow($rawRow instanceof Collection ? $rawRow->all() : (array) $rawRow);
            $rowNumber = (int) ($data['_row'] ?? $data['row'] ?? ($index + 1));
            unset($data['_row'], $data['row']);

            $errors = match ($type) {
                ImportType::Anggota => $this->validateMemberRow($data, $context),
                ImportType::Buku => $this->validateBookRow($data, $context),
                ImportType::Libur => $this->validateHolidayRow($data, $context, $seenHolidayDates),
                ImportType::PinjamanBerjalan => $this->validateRunningLoanRow($data, $context, $seenCopyIds),
                ImportType::KenaikanKelas => ['Tipe impor kenaikan kelas tidak menggunakan unggahan Excel.'],
            };

            $results[] = [
                'row' => $rowNumber,
                'data' => $data,
                'errors' => $errors,
            ];
        }

        return [
            'type' => $type,
            'rows' => $results,
            'total' => count($results),
            'valid' => count(array_filter($results, fn (array $row): bool => $row['errors'] === [])),
            'failed' => count(array_filter($results, fn (array $row): bool => $row['errors'] !== [])),
        ];
    }

    /**
     * Persist all valid rows and record the import outcome in import_logs.
     *
     * @param  array{type: ImportType, rows: array<int, array{row: int, data: array<string, string>, errors: array<int, string>}>, total: int, valid: int, failed: int}  $validation
     */
    public function commit(ImportType $type, array $validation, ?string $fileName, User $actor): ImportLog
    {
        $failed = [];
        $success = 0;

        foreach ($validation['rows'] as $row) {
            if ($row['errors'] !== []) {
                $failed[] = [
                    'row' => $row['row'],
                    'data' => $row['data'],
                    'errors' => $row['errors'],
                ];

                continue;
            }

            try {
                DB::transaction(fn () => $this->importRow($type, $row['data'], $actor));
                $success++;
            } catch (Throwable $exception) {
                $failed[] = [
                    'row' => $row['row'],
                    'data' => $row['data'],
                    'errors' => [$exception->getMessage()],
                ];
            }
        }

        $log = ImportLog::query()->create([
            'type' => $type,
            'file_name' => $fileName,
            'total_rows' => $validation['total'],
            'success_rows' => $success,
            'failed_rows' => count($failed),
            'error_detail' => ['failed' => $failed],
            'user_id' => $actor->id,
            'created_at' => now(),
        ]);

        ActivityLog::record(
            'import.completed',
            "Impor {$type->label()} dari ".($fileName ?? 'berkas').": {$success} baris berhasil, ".count($failed).' gagal.',
            $actor->id,
        );

        return $log;
    }

    /**
     * Build lookup maps used during row validation.
     *
     * @return array{
     *     member_types: Collection<string, MemberType>,
     *     categories: Collection<string, Category>,
     *     shelves: Collection<string, Shelf>,
     *     holidays: array<int, string>
     * }
     */
    private function buildLookupContext(): array
    {
        return [
            'member_types' => MemberType::query()->get()->keyBy(fn (MemberType $type): string => mb_strtolower(trim($type->name))),
            'categories' => Category::query()->get()->keyBy(fn (Category $category): string => mb_strtolower(trim($category->name))),
            'shelves' => Shelf::query()->get()->keyBy(fn (Shelf $shelf): string => mb_strtolower(trim($shelf->code))),
            'holidays' => Holiday::query()->pluck('date')->map(fn (mixed $date): string => Carbon::parse($date)->toDateString())->all(),
        ];
    }

    /**
     * Validate a member import row.
     *
     * @param  array<string, string>  $data
     * @param  array<string, mixed>  $context
     * @return array<int, string>
     */
    private function validateMemberRow(array $data, array $context): array
    {
        $errors = [];

        if (($data['nama'] ?? '') === '') {
            $errors[] = 'Kolom nama wajib diisi.';
        }

        $nis = $data['nis'] ?? $data['id_number'] ?? $data['nik'] ?? '';
        if (mb_strlen($nis) > 30) {
            $errors[] = 'Kolom nis maksimal 30 karakter.';
        }

        $memberTypeName = mb_strtolower($data['jenis_anggota'] ?? '');

        if ($memberTypeName === '') {
            $errors[] = 'Kolom jenis_anggota wajib diisi.';
        } elseif (! $context['member_types']->has($memberTypeName)) {
            $errors[] = "Jenis anggota \"{$data['jenis_anggota']}\" tidak ditemukan.";
        }

        if (($data['email'] ?? '') !== '' && filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Format email tidak valid.';
        }

        $joinedAt = $this->parseDate($data['tanggal_daftar'] ?? null);
        $expiredAt = $this->parseDate($data['tanggal_kadaluarsa'] ?? null);

        if (($data['tanggal_daftar'] ?? '') !== '' && $joinedAt === null) {
            $errors[] = 'Format tanggal_daftar harus YYYY-MM-DD.';
        }

        if (($data['tanggal_kadaluarsa'] ?? '') !== '' && $expiredAt === null) {
            $errors[] = 'Format tanggal_kadaluarsa harus YYYY-MM-DD.';
        }

        if ($joinedAt !== null && $expiredAt !== null && $expiredAt->isBefore($joinedAt)) {
            $errors[] = 'Tanggal kadaluarsa tidak boleh sebelum tanggal daftar.';
        }

        return $errors;
    }

    /**
     * Validate a book import row (supports both Buku Induk 15-column template and legacy headings).
     *
     * @param  array<string, string>  $data
     * @param  array<string, mixed>  $context
     * @return array<int, string>
     */
    private function validateBookRow(array $data, array $context): array
    {
        $errors = [];

        $title = $data['judul_buku'] ?? $data['judul'] ?? '';
        if ($title === '') {
            $errors[] = 'Kolom JUDUL BUKU wajib diisi.';
        }

        if (($data['kategori'] ?? '') !== '' && ! $context['categories']->has(mb_strtolower($data['kategori']))) {
            $errors[] = "Kategori \"{$data['kategori']}\" tidak ditemukan.";
        }

        if (($data['rak'] ?? '') !== '' && ! $context['shelves']->has(mb_strtolower($data['rak']))) {
            $errors[] = "Rak \"{$data['rak']}\" tidak ditemukan.";
        }

        $copies = $data['jumlah'] ?? $data['jumlah_eksemplar'] ?? '';
        if ($copies !== '' && (! ctype_digit($copies) || (int) $copies < 1)) {
            $errors[] = 'Kolom JUMLAH harus bilangan bulat minimal 1.';
        }

        $rawPrice = $data['harga'] ?? '';
        if ($rawPrice !== '' && $this->parsePrice($rawPrice) === null) {
            $errors[] = 'Kolom HARGA harus berupa angka (mis. 105000 atau Rp105,000).';
        }

        $year = $data['tahun_terbit'] ?? $data['tahun'] ?? '';
        if ($year !== '' && (! ctype_digit($year) || strlen($year) !== 4)) {
            $errors[] = 'Kolom TAHUN TERBIT harus 4 digit angka.';
        }

        $rawDate = $data['hari_tanggal'] ?? $data['tanggal_masuk'] ?? '';
        if ($rawDate !== '' && $this->parseDate($rawDate) === null) {
            $errors[] = 'Format HARI/TANGGAL tidak dikenali (contoh: Kamis, 01 Januari 2026 atau 2026-01-01).';
        }

        return $errors;
    }

    /**
     * Validate a holiday import row and reject duplicate dates.
     *
     * @param  array<string, string>  $data
     * @param  array<string, mixed>  $context
     * @param  array<int, string>  $seenDates
     * @return array<int, string>
     */
    private function validateHolidayRow(array $data, array $context, array &$seenDates): array
    {
        $errors = [];
        $date = $this->parseDate($data['tanggal'] ?? null);

        if (($data['tanggal'] ?? '') === '') {
            $errors[] = 'Kolom tanggal wajib diisi.';
        } elseif ($date === null) {
            $errors[] = 'Format tanggal harus YYYY-MM-DD.';
        } else {
            $dateString = $date->toDateString();

            if (in_array($dateString, $context['holidays'], true)) {
                $errors[] = "Hari libur {$dateString} sudah ada di kalender.";
            } elseif (in_array($dateString, $seenDates, true)) {
                $errors[] = "Tanggal {$dateString} duplikat di dalam berkas.";
            } else {
                $seenDates[] = $dateString;
            }
        }

        if (($data['nama'] ?? '') === '') {
            $errors[] = 'Kolom nama wajib diisi.';
        }

        if (($data['jenis'] ?? '') !== '' && ! in_array($data['jenis'], array_column(HolidayType::cases(), 'value'), true)) {
            $errors[] = 'Jenis libur harus nasional, cuti_bersama, atau perpustakaan.';
        }

        return $errors;
    }

    /**
     * Validate a running loan import row.
     *
     * @param  array<string, string>  $data
     * @return array<int, string>
     */
    private function validateRunningLoanRow(array $data, array $context, array &$seenCopyIds): array
    {
        $errors = [];

        $member = $this->findMember($data['kode_anggota'] ?? '');

        if (($data['kode_anggota'] ?? '') === '') {
            $errors[] = 'Kolom kode_anggota wajib diisi.';
        } elseif ($member === null) {
            $errors[] = "Anggota \"{$data['kode_anggota']}\" tidak ditemukan.";
        }

        $copy = $this->findCopy($data['barcode'] ?? '');

        if (($data['barcode'] ?? '') === '') {
            $errors[] = 'Kolom barcode wajib diisi.';
        } elseif ($copy === null) {
            $errors[] = "Eksemplar \"{$data['barcode']}\" tidak ditemukan.";
        } else {
            $isActive = LoanItem::query()
                ->where('copy_id', $copy->id)
                ->where('return_status', ReturnStatus::Dipinjam->value)
                ->exists();

            if ($isActive) {
                $errors[] = "Eksemplar {$copy->barcode} masih dalam pinjaman aktif.";
            } elseif (in_array($copy->id, $seenCopyIds, true)) {
                $errors[] = "Eksemplar {$copy->barcode} duplikat di dalam berkas.";
            } else {
                $seenCopyIds[] = $copy->id;
            }
        }

        $loanDate = $this->parseDate($data['tanggal_pinjam'] ?? null);
        $dueDate = $this->parseDate($data['jatuh_tempo'] ?? null);

        if (($data['tanggal_pinjam'] ?? '') === '' || $loanDate === null) {
            $errors[] = 'Tanggal pinjam wajib diisi dengan format YYYY-MM-DD.';
        }

        if (($data['jatuh_tempo'] ?? '') === '' || $dueDate === null) {
            $errors[] = 'Jatuh tempo wajib diisi dengan format YYYY-MM-DD.';
        }

        if ($loanDate !== null && $dueDate !== null && $dueDate->isBefore($loanDate)) {
            $errors[] = 'Jatuh tempo tidak boleh sebelum tanggal pinjam.';
        }

        return $errors;
    }

    /**
     * Import one validated row.
     *
     * @param  array<string, string>  $data
     */
    private function importRow(ImportType $type, array $data, User $actor): void
    {
        match ($type) {
            ImportType::Anggota => $this->importMemberRow($data),
            ImportType::Buku => $this->importBookRow($data, $actor),
            ImportType::Libur => $this->importHolidayRow($data),
            ImportType::PinjamanBerjalan => $this->importRunningLoanRow($data, $actor),
            ImportType::KenaikanKelas => null,
        };
    }

    /**
     * Create a member with an auto-generated card code and QR token.
     *
     * @param  array<string, string>  $data
     */
    private function importMemberRow(array $data): void
    {
        $memberType = MemberType::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($data['jenis_anggota'])])
            ->firstOrFail();

        $joinedAt = $this->parseDate($data['tanggal_daftar'] ?? null) ?? today();
        $expiredAt = $this->parseDate($data['tanggal_kadaluarsa'] ?? null)
            ?? $joinedAt->copy()->addMonths($memberType->membership_months);

        Member::query()->create([
            'member_code' => $this->codeGenerator->generateMemberCode($joinedAt->year, $memberType),
            'qr_token' => $this->codeGenerator->generateQrToken(),
            'member_type_id' => $memberType->id,
            'name' => $data['nama'],
            'id_number' => $this->nullable($data['nis'] ?? $data['id_number'] ?? $data['nik'] ?? null),
            'email' => $this->nullable($data['email'] ?? null),
            'phone' => $this->nullable($data['telepon'] ?? null),
            'address' => $this->nullable($data['alamat'] ?? null),
            'joined_at' => $joinedAt->toDateString(),
            'expired_at' => $expiredAt->toDateString(),
            'status' => MemberStatus::Aktif,
            'is_group' => false,
            'contact_person' => $this->nullable($data['penanggung_jawab'] ?? null),
            'class_name' => $this->nullable($data['kelas'] ?? null),
            'academic_year' => $this->nullable($data['tahun_ajaran'] ?? null),
        ]);
    }

    /**
     * Create a book and the requested number of copies.
     *
     * @param  array<string, string>  $data
     */
    private function importBookRow(array $data, User $actor): void
    {
        $categoryName = $data['kategori'] ?? '';
        $description = $this->nullable($data['deskripsi'] ?? null);

        $category = $categoryName !== ''
            ? Category::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($categoryName)])->first()
            : ($description !== null
                ? Category::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($description)])->first()
                : null);

        $shelf = ($data['rak'] ?? '') !== ''
            ? Shelf::query()->whereRaw('LOWER(code) = ?', [mb_strtolower($data['rak'])])->first()
            : null;

        $entryDate = $this->parseDate($data['hari_tanggal'] ?? $data['tanggal_masuk'] ?? null);
        $entryMonth = $this->nullable($data['bulan'] ?? null)
            ?? ($entryDate !== null ? $entryDate->locale('id')->translatedFormat('F') : null);
        $year = $data['tahun_terbit'] ?? $data['tahun'] ?? '';
        $price = $this->parsePrice($data['harga'] ?? null);

        $book = Book::query()->create([
            'inventory_number' => $this->nullable($data['no_induk'] ?? null),
            'entry_date' => $entryDate?->toDateString(),
            'isbn' => $this->nullable($data['isbn'] ?? null),
            'title' => $data['judul_buku'] ?? $data['judul'],
            'author' => $this->nullable($data['pengarang'] ?? null),
            'publish_city' => $this->nullable($data['kota_terbit'] ?? null),
            'publisher' => $this->nullable($data['penerbit'] ?? null),
            'year' => $year !== '' ? (int) $year : null,
            'category_id' => $category?->id,
            'call_number' => $this->nullable($data['no_klasifikasi'] ?? $data['nomor_panggil'] ?? null),
            'source' => $this->nullable($data['sumber'] ?? null),
            'price' => $price,
            'entry_month' => $entryMonth,
            'description' => $description,
        ]);

        $copiesRaw = $data['jumlah'] ?? $data['jumlah_eksemplar'] ?? '';
        $copies = $copiesRaw !== '' ? (int) $copiesRaw : 1;

        for ($i = 0; $i < $copies; $i++) {
            $copy = BookCopy::query()->create([
                'book_id' => $book->id,
                'barcode' => $this->codeGenerator->generateCopyBarcode($book),
                'qr_token' => $this->codeGenerator->generateQrToken(),
                'shelf_id' => $shelf?->id,
            ]);

            $this->movementLogger->record($copy, MovementType::Masuk, $actor, $shelf, note: 'Eksemplar dari impor buku.');
        }
    }

    /**
     * Create a holiday from the yearly calendar import without shifting loans.
     *
     * @param  array<string, string>  $data
     */
    private function importHolidayRow(array $data): void
    {
        $date = $this->parseDate($data['tanggal'] ?? null);

        if ($date === null) {
            return;
        }

        $type = ($data['jenis'] ?? '') !== ''
            ? HolidayType::from($data['jenis'])
            : HolidayType::Nasional;

        Holiday::query()->create([
            'date' => $date->toDateString(),
            'name' => $data['nama'],
            'type' => $type,
            'source' => HolidaySource::Impor,
        ]);

        $this->holidayService->clearCache($date->year);
    }

    /**
     * Create a historical/running loan with its existing due date.
     *
     * @param  array<string, string>  $data
     */
    private function importRunningLoanRow(array $data, User $actor): void
    {
        $member = $this->findMember($data['kode_anggota']);
        $copy = $this->findCopy($data['barcode']);
        $loanDate = $this->parseDate($data['tanggal_pinjam']);
        $dueDate = $this->parseDate($data['jatuh_tempo']);

        if ($member === null || $copy === null || $loanDate === null || $dueDate === null) {
            return;
        }

        $loan = Loan::query()->create([
            'member_id' => $member->id,
            'user_id' => $actor->id,
            'loan_date' => $loanDate->toDateString(),
            'created_at' => now(),
        ]);

        $item = LoanItem::query()->create([
            'loan_id' => $loan->id,
            'copy_id' => $copy->id,
            'due_date' => $dueDate->toDateString(),
            'due_date_original' => $dueDate->toDateString(),
            'renew_count' => 0,
            'return_status' => ReturnStatus::Dipinjam,
        ]);

        $this->movementLogger->record(
            $copy,
            MovementType::Pinjam,
            $actor,
            member: $member,
            loanItemId: $item->id,
            note: 'Pinjaman berjalan dari impor data lama.',
        );
    }

    /**
     * Normalize header keys and values for consistent validation.
     *
     * @param  array<string|int, mixed>  $row
     * @return array<string, string>
     */
    private function normalizeRow(array $row): array
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            $normalizedKey = strtolower(trim((string) $key));
            $normalizedKey = str_replace("\xEF\xBB\xBF", '', $normalizedKey);
            $normalizedKey = preg_replace('/[^a-z0-9]+/', '_', $normalizedKey) ?? '';
            $normalizedKey = trim($normalizedKey, '_');

            if ($normalizedKey === '') {
                $normalizedKey = (string) $key;
            }

            $normalized[$normalizedKey] = $this->stringValue($value);
        }

        return $normalized;
    }

    /**
     * Convert a cell value to a trimmed string.
     */
    private function stringValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return trim((string) $value);
    }

    /**
     * Parse common Excel/CSV date representations.
     */
    private function parseDate(mixed $value): ?CarbonInterface
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        if ($trimmed === '') {
            return null;
        }

        if (is_numeric($trimmed)) {
            $numeric = (float) $trimmed;

            if ($numeric > 0 && $numeric <= 2958465) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($numeric))->startOfDay();
            }

            if (strlen($trimmed) === 8) {
                $parsed = Carbon::createFromFormat('Ymd', $trimmed);

                return $parsed !== false ? $parsed->startOfDay() : null;
            }
        }

        try {
            return Carbon::parse($this->normalizeIndonesianDate($trimmed))->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Translate Indonesian weekday/month names into English for Carbon parsing.
     */
    private function normalizeIndonesianDate(string $value): string
    {
        $cleaned = preg_replace('/^(senin|selasa|rabu|kamis|jumat|jum\'at|sabtu|minggu)\s*,?\s*/iu', '', $value) ?? $value;

        $months = [
            'januari' => 'January',
            'februari' => 'February',
            'maret' => 'March',
            'april' => 'April',
            'mei' => 'May',
            'juni' => 'June',
            'juli' => 'July',
            'agustus' => 'August',
            'september' => 'September',
            'oktober' => 'October',
            'november' => 'November',
            'desember' => 'December',
        ];

        return str_ireplace(array_keys($months), array_values($months), trim($cleaned));
    }

    /**
     * Parse numeric or Rupiah-formatted price strings (e.g. "Rp105,000" or "Rp 105.000").
     */
    private function parsePrice(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        if (is_numeric($trimmed)) {
            return (float) $trimmed;
        }

        $cleaned = preg_replace('/^rp\.?\s*/i', '', $trimmed) ?? $trimmed;
        $cleaned = str_replace(' ', '', $cleaned);

        if (preg_match('/^\d{1,3}([.,]\d{3})+$/', $cleaned) === 1) {
            $cleaned = str_replace(['.', ','], '', $cleaned);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $cleaned) === 1) {
            $cleaned = str_replace(',', '.', $cleaned);
        } else {
            $cleaned = str_replace(',', '', $cleaned);
        }

        return is_numeric($cleaned) ? (float) $cleaned : null;
    }

    /**
     * Find a member by card code or QR token.
     */
    private function findMember(string $code): ?Member
    {
        $trimmed = trim($code);

        if ($trimmed === '') {
            return null;
        }

        return Member::query()
            ->where('member_code', $trimmed)
            ->orWhere('qr_token', $trimmed)
            ->first();
    }

    /**
     * Find a physical copy by barcode or QR token.
     */
    private function findCopy(string $code): ?BookCopy
    {
        $trimmed = trim($code);

        if ($trimmed === '') {
            return null;
        }

        return BookCopy::query()
            ->where('barcode', $trimmed)
            ->orWhere('qr_token', $trimmed)
            ->first();
    }

    /**
     * Convert blank optional values to null.
     */
    private function nullable(?string $value): ?string
    {
        $trimmed = $value !== null ? trim($value) : '';

        return $trimmed === '' ? null : $trimmed;
    }
}
