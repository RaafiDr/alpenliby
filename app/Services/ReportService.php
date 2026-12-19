<?php

namespace App\Services;

use App\Enums\CopyCondition;
use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\FineStatus;
use App\Enums\MovementType;
use App\Enums\ReservationStatus;
use App\Enums\ReturnStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookMovement;
use App\Models\Fine;
use App\Models\ImportLog;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\MemberSanction;
use App\Models\PurchaseRequest;
use App\Models\Reservation;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Get the catalog of all 13 managerial reports.
     *
     * @return array<string, array{title: string, description: string}>
     */
    public function catalog(): array
    {
        return [
            'peminjaman' => [
                'title' => '1. Peminjaman per Periode',
                'description' => 'Rekap jumlah transaksi dan buku dipinjam secara harian atau bulanan.',
            ],
            'buku-terpopuler' => [
                'title' => '2. Buku Paling Sering Dipinjam',
                'description' => 'Peringkat judul buku berdasarkan frekuensi peminjaman pada periode terpilih.',
            ],
            'anggota-teraktif' => [
                'title' => '3. Anggota Paling Aktif',
                'description' => 'Peringkat anggota berdasarkan jumlah transaksi dan buku yang dipinjam.',
            ],
            'keterlambatan-denda' => [
                'title' => '4. Keterlambatan & Denda Tertunggak',
                'description' => 'Daftar pinjaman melewati jatuh tempo dan tagihan denda yang belum dibayar.',
            ],
            'pendapatan-denda' => [
                'title' => '5. Pendapatan Denda per Periode',
                'description' => 'Rekap pembayaran denda lunas dan pembebasan denda dalam periode.',
            ],
            'stok-rusak-hilang' => [
                'title' => '6. Stok Buku & Buku Rusak/Hilang',
                'description' => 'Ringkasan ketersediaan koleksi dan daftar eksemplar rusak, perbaikan, atau hilang.',
            ],
            'keanggotaan' => [
                'title' => '7. Anggota Baru & Akan Habis',
                'description' => 'Daftar anggota baru dalam periode dan kartu yang akan habis dalam 30 hari.',
            ],
            'kunjungan' => [
                'title' => '8. Kunjungan Pengunjung',
                'description' => 'Rekap kunjungan per hari, jam ramai, dan jenis anggota/kelas.',
            ],
            'sanksi' => [
                'title' => '9. Sanksi Anggota',
                'description' => 'Daftar peringatan dan suspend anggota beserta alasan dan masa berlakunya.',
            ],
            'pengadaan' => [
                'title' => '10. Pengadaan & Antrean Reservasi',
                'description' => 'Usulan pengadaan terbanyak, status pembelian, dan buku dengan antrean terpanjang.',
            ],
            'peminjaman-massal' => [
                'title' => '11. Peminjaman Massal Kelas/Kelompok',
                'description' => 'Rekap transaksi peminjaman kelompok beserta sisa buku yang masih dipinjam.',
            ],
            'impor-libur' => [
                'title' => '12. Riwayat Impor & Penyesuaian Libur',
                'description' => 'Log impor Excel/CSV dan daftar pinjaman yang jatuh temponya digeser akibat libur.',
            ],
            'pergerakan-buku' => [
                'title' => '13. Rekap Kartu Pergerakan Buku',
                'description' => 'Catatan buku hilang, ditemukan kembali, pindah rak, dan perbaikan per periode.',
            ],
        ];
    }

    /**
     * Build a report dataset by key and date filters.
     *
     * @return array{
     *     key: string,
     *     title: string,
     *     description: string,
     *     start_date: string,
     *     end_date: string,
     *     granularity: string,
     *     summary: array<string, string|int>,
     *     headings: array<int, string>,
     *     rows: Collection<int, array<int, mixed>>
     * }
     */
    public function build(string $key, ?string $startDate = null, ?string $endDate = null, string $granularity = 'daily'): array
    {
        $catalog = $this->catalog();

        if (! isset($catalog[$key])) {
            abort(404, 'Jenis laporan tidak ditemukan.');
        }

        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : today()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : today()->endOfDay();

        if ($end->isBefore($start)) {
            $end = $start->copy()->endOfDay();
        }

        $granularity = in_array($granularity, ['daily', 'monthly'], true) ? $granularity : 'daily';

        $data = match ($key) {
            'peminjaman' => $this->loansByPeriod($start, $end, $granularity),
            'buku-terpopuler' => $this->popularBooks($start, $end),
            'anggota-teraktif' => $this->activeMembers($start, $end),
            'keterlambatan-denda' => $this->overdueAndUnpaidFines(),
            'pendapatan-denda' => $this->fineRevenue($start, $end),
            'stok-rusak-hilang' => $this->stockAndDamagedLost(),
            'keanggotaan' => $this->membershipActivity($start, $end),
            'kunjungan' => $this->visitsReport($start, $end),
            'sanksi' => $this->sanctionsReport($start, $end),
            'pengadaan' => $this->procurementReport($start, $end),
            'peminjaman-massal' => $this->groupLoansReport($start, $end),
            'impor-libur' => $this->importAndHolidayAdjustments($start, $end),
            'pergerakan-buku' => $this->movementsReport($start, $end),
        };

        return [
            'key' => $key,
            'title' => $catalog[$key]['title'],
            'description' => $catalog[$key]['description'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'granularity' => $granularity,
            ...$data,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function loansByPeriod(Carbon $start, Carbon $end, string $granularity): array
    {
        $loans = Loan::query()
            ->with('items')
            ->whereBetween('loan_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('loan_date')
            ->get();

        $grouped = $loans->groupBy(fn (Loan $loan): string => $granularity === 'monthly'
            ? $loan->loan_date->format('Y-m')
            : $loan->loan_date->format('Y-m-d'));

        $rows = $grouped->map(function (Collection $bucket, string $period): array {
            $items = $bucket->flatMap->items;

            return [
                $period,
                $bucket->count(),
                $items->count(),
                $items->where('return_status', ReturnStatus::Dipinjam)->count(),
                $items->where('return_status', '!=', ReturnStatus::Dipinjam)->count(),
            ];
        })->values();

        $allItems = $loans->flatMap->items;

        return [
            'summary' => [
                'Total Transaksi' => $loans->count(),
                'Total Buku Dipinjam' => $allItems->count(),
                'Masih Dipinjam' => $allItems->where('return_status', ReturnStatus::Dipinjam)->count(),
            ],
            'headings' => ['Periode', 'Jumlah Transaksi', 'Total Eksemplar', 'Masih Dipinjam', 'Sudah Kembali/Selesai'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function popularBooks(Carbon $start, Carbon $end): array
    {
        $items = LoanItem::query()
            ->with(['copy.book.category', 'loan'])
            ->whereHas('loan', fn ($q) => $q->whereBetween('loan_date', [$start->toDateString(), $end->toDateString()]))
            ->get();

        $rows = $items
            ->filter(fn (LoanItem $item): bool => $item->copy?->book !== null)
            ->groupBy(fn (LoanItem $item): int => $item->copy->book_id)
            ->map(function (Collection $bucket): array {
                /** @var Book $book */
                $book = $bucket->first()->copy->book;

                return [
                    $book->title,
                    $book->author ?: '-',
                    $book->category?->name ?? '-',
                    $book->isbn ?: '-',
                    $bucket->count(),
                ];
            })
            ->sortByDesc(fn (array $row): int => $row[4])
            ->values();

        return [
            'summary' => [
                'Judul Dipinjam' => $rows->count(),
                'Total Sirkulasi' => $items->count(),
            ],
            'headings' => ['Judul Buku', 'Pengarang', 'Kategori', 'ISBN', 'Kali Dipinjam'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function activeMembers(Carbon $start, Carbon $end): array
    {
        $loans = Loan::query()
            ->with(['member.memberType', 'items'])
            ->whereBetween('loan_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $rows = $loans
            ->filter(fn (Loan $loan): bool => $loan->member !== null)
            ->groupBy('member_id')
            ->map(function (Collection $bucket): array {
                /** @var Member $member */
                $member = $bucket->first()->member;
                $itemCount = $bucket->sum(fn (Loan $loan): int => $loan->items->count());

                return [
                    $member->member_code,
                    $member->name,
                    $member->memberType?->name ?? '-',
                    $member->class_name ?: '-',
                    $bucket->count(),
                    $itemCount,
                ];
            })
            ->sortByDesc(fn (array $row): int => $row[5])
            ->values();

        return [
            'summary' => [
                'Anggota Meminjam' => $rows->count(),
                'Total Transaksi' => $loans->count(),
            ],
            'headings' => ['Kode Anggota', 'Nama', 'Jenis Anggota', 'Kelas', 'Jumlah Transaksi', 'Total Buku'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function overdueAndUnpaidFines(): array
    {
        $overdueItems = LoanItem::query()
            ->with(['loan.member', 'copy.book'])
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->whereDate('due_date', '<', today())
            ->orderBy('due_date')
            ->get();

        $unpaidFines = Fine::query()
            ->with(['member', 'loanItem.copy.book'])
            ->where('status', FineStatus::BelumBayar->value)
            ->orderByDesc('id')
            ->get();

        $rows = collect();

        foreach ($overdueItems as $item) {
            $rows->push([
                'Terlambat Aktif',
                $item->loan?->member?->member_code ?? '-',
                $item->loan?->member?->name ?? '-',
                $item->copy?->book?->title ?? '-',
                $item->copy?->barcode ?? '-',
                $item->due_date?->format('d/m/Y') ?? '-',
                $item->due_date ? $item->due_date->diffInDays(today()).' hari kalender' : '-',
                'Berjalan',
            ]);
        }

        foreach ($unpaidFines as $fine) {
            $rows->push([
                'Denda Tertunggak',
                $fine->member?->member_code ?? '-',
                $fine->member?->name ?? '-',
                $fine->loanItem?->copy?->book?->title ?? '-',
                $fine->loanItem?->copy?->barcode ?? '-',
                $fine->due_date_ref?->format('d/m/Y') ?? '-',
                $fine->late_days > 0 ? "{$fine->late_days} hari buka" : $fine->reason?->label(),
                'Rp'.number_format((float) $fine->amount, 0, ',', '.'),
            ]);
        }

        $totalUnpaid = (float) $unpaidFines->sum('amount');

        return [
            'summary' => [
                'Pinjaman Terlambat' => $overdueItems->count(),
                'Tagihan Denda Aktif' => $unpaidFines->count(),
                'Total Denda Tertunggak' => 'Rp'.number_format($totalUnpaid, 0, ',', '.'),
            ],
            'headings' => ['Kategori', 'Kode Anggota', 'Nama Anggota', 'Judul Buku', 'Barcode', 'Jatuh Tempo', 'Keterangan', 'Nominal'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function fineRevenue(Carbon $start, Carbon $end): array
    {
        $paidFines = Fine::query()
            ->with(['member', 'loanItem.copy.book'])
            ->where('status', FineStatus::Lunas->value)
            ->whereBetween('paid_at', [$start, $end])
            ->orderByDesc('paid_at')
            ->get();

        $waivedCount = Fine::query()
            ->where('status', FineStatus::Dibebaskan->value)
            ->count();

        $rows = $paidFines->map(fn (Fine $fine): array => [
            $fine->paid_at?->format('d/m/Y H:i') ?? '-',
            $fine->member?->member_code ?? '-',
            $fine->member?->name ?? '-',
            $fine->loanItem?->copy?->book?->title ?? '-',
            $fine->reason?->label() ?? '-',
            $fine->late_days,
            'Rp'.number_format((float) $fine->amount, 0, ',', '.'),
        ]);

        return [
            'summary' => [
                'Transaksi Lunas' => $paidFines->count(),
                'Total Pendapatan' => 'Rp'.number_format((float) $paidFines->sum('amount'), 0, ',', '.'),
                'Total Denda Dibebaskan (All-time)' => $waivedCount,
            ],
            'headings' => ['Tanggal Bayar', 'Kode Anggota', 'Nama', 'Buku', 'Alasan', 'Hari Terlambat', 'Nominal'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function stockAndDamagedLost(): array
    {
        $totalTitles = Book::query()->count();
        $totalCopies = BookCopy::query()->count();
        $available = BookCopy::query()->where('status', CopyStatus::Tersedia->value)->count();
        $borrowed = BookCopy::query()->where('status', CopyStatus::Dipinjam->value)->count();
        $held = BookCopy::query()->where('status', CopyStatus::Ditahan->value)->count();

        $problemCopies = BookCopy::query()
            ->with(['book', 'shelf'])
            ->where(function ($q): void {
                $q->whereIn('condition_', [CopyCondition::Rusak->value, CopyCondition::Hilang->value])
                    ->orWhereIn('location', [CopyLocation::Perbaikan->value, CopyLocation::Hilang->value]);
            })
            ->orderBy('barcode')
            ->get();

        $rows = $problemCopies->map(fn (BookCopy $copy): array => [
            $copy->barcode,
            $copy->book?->title ?? '-',
            $copy->shelf?->code ?? '-',
            $copy->condition_?->label() ?? '-',
            $copy->location?->label() ?? '-',
            $copy->status?->label() ?? '-',
        ]);

        return [
            'summary' => [
                'Total Judul' => $totalTitles,
                'Total Eksemplar' => $totalCopies,
                'Tersedia / Dipinjam / Ditahan' => "{$available} / {$borrowed} / {$held}",
                'Rusak / Hilang' => $problemCopies->count(),
            ],
            'headings' => ['Barcode', 'Judul Buku', 'Rak', 'Kondisi', 'Lokasi', 'Status'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function membershipActivity(Carbon $start, Carbon $end): array
    {
        $newMembers = Member::query()
            ->with('memberType')
            ->whereBetween('joined_at', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('joined_at')
            ->get();

        $expiringMembers = Member::query()
            ->with('memberType')
            ->whereDate('expired_at', '>=', today())
            ->whereDate('expired_at', '<=', today()->addDays(30))
            ->orderBy('expired_at')
            ->get();

        $rows = collect();

        foreach ($newMembers as $member) {
            $rows->push([
                'Anggota Baru',
                $member->member_code,
                $member->name,
                $member->memberType?->name ?? '-',
                $member->joined_at?->format('d/m/Y') ?? '-',
                $member->expired_at?->format('d/m/Y') ?? '-',
                $member->status?->label() ?? '-',
            ]);
        }

        foreach ($expiringMembers as $member) {
            $rows->push([
                'Akan Habis (<=30 hari)',
                $member->member_code,
                $member->name,
                $member->memberType?->name ?? '-',
                $member->joined_at?->format('d/m/Y') ?? '-',
                $member->expired_at?->format('d/m/Y') ?? '-',
                $member->status?->label() ?? '-',
            ]);
        }

        return [
            'summary' => [
                'Anggota Baru (Periode)' => $newMembers->count(),
                'Akan Habis (<=30 Hari)' => $expiringMembers->count(),
            ],
            'headings' => ['Kategori', 'Kode Anggota', 'Nama', 'Jenis', 'Tanggal Daftar', 'Berlaku Hingga', 'Status'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function visitsReport(Carbon $start, Carbon $end): array
    {
        $visits = Visit::query()
            ->with('member.memberType')
            ->whereBetween('visited_at', [$start, $end])
            ->orderByDesc('visited_at')
            ->get();

        $peakHour = $visits
            ->groupBy(fn (Visit $visit): string => $visit->visited_at->format('H:00'))
            ->sortByDesc->count()
            ->keys()
            ->first() ?? '-';

        $rows = $visits
            ->groupBy(fn (Visit $visit): string => $visit->visited_at->format('Y-m-d'))
            ->map(function (Collection $bucket, string $date): array {
                $memberCount = $bucket->whereNotNull('member_id')->count();
                $guestCount = $bucket->whereNull('member_id')->count();
                $topHour = $bucket->groupBy(fn (Visit $v): string => $v->visited_at->format('H:00'))
                    ->sortByDesc->count()
                    ->keys()
                    ->first() ?? '-';

                return [
                    $date,
                    $bucket->count(),
                    $memberCount,
                    $guestCount,
                    $topHour,
                ];
            })
            ->values();

        return [
            'summary' => [
                'Total Kunjungan' => $visits->count(),
                'Anggota / Tamu' => $visits->whereNotNull('member_id')->count().' / '.$visits->whereNull('member_id')->count(),
                'Jam Ramai' => $peakHour,
            ],
            'headings' => ['Tanggal', 'Total Kunjungan', 'Anggota', 'Tamu Non-Anggota', 'Jam Paling Ramai'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function sanctionsReport(Carbon $start, Carbon $end): array
    {
        $sanctions = MemberSanction::query()
            ->with('member')
            ->whereBetween('start_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('start_date')
            ->get();

        $rows = $sanctions->map(fn (MemberSanction $sanction): array => [
            $sanction->member?->member_code ?? '-',
            $sanction->member?->name ?? '-',
            $sanction->type?->label() ?? '-',
            $sanction->reason,
            $sanction->start_date?->format('d/m/Y') ?? '-',
            $sanction->end_date?->format('d/m/Y') ?? '-',
            $sanction->status?->label() ?? '-',
        ]);

        return [
            'summary' => [
                'Total Sanksi (Periode)' => $sanctions->count(),
                'Masih Aktif' => $sanctions->filter(fn (MemberSanction $s): bool => $s->status?->value === 'aktif')->count(),
            ],
            'headings' => ['Kode Anggota', 'Nama', 'Jenis Sanksi', 'Alasan', 'Mulai', 'Berakhir', 'Status'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function procurementReport(Carbon $start, Carbon $end): array
    {
        $requests = PurchaseRequest::query()
            ->with(['member', 'book'])
            ->whereBetween('requested_at', [$start, $end])
            ->orderByDesc('requested_at')
            ->get();

        $topQueues = Reservation::query()
            ->with('book')
            ->whereIn('status', [ReservationStatus::Antre->value, ReservationStatus::SiapDiambil->value])
            ->get()
            ->groupBy('book_id')
            ->map(fn (Collection $bucket): array => [
                'title' => $bucket->first()?->book?->title ?? '-',
                'count' => $bucket->count(),
            ])
            ->sortByDesc('count')
            ->take(5);

        $rows = $requests->map(fn (PurchaseRequest $req): array => [
            $req->requested_at?->format('d/m/Y') ?? '-',
            $req->title,
            $req->author ?: '-',
            $req->isbn ?: '-',
            $req->member?->name ?? 'Petugas',
            $req->status?->label() ?? '-',
            $req->book?->title ?? '-',
        ]);

        $longestQueueText = $topQueues->isEmpty()
            ? 'Tidak ada antrean'
            : $topQueues->first()['title'].' ('.$topQueues->first()['count'].')';

        return [
            'summary' => [
                'Total Usulan (Periode)' => $requests->count(),
                'Sudah Dibeli' => $requests->filter(fn (PurchaseRequest $r): bool => $r->status?->value === 'dibeli')->count(),
                'Antrean Reservasi Terpanjang' => $longestQueueText,
            ],
            'headings' => ['Tanggal Usulan', 'Judul', 'Pengarang', 'ISBN', 'Pengusul', 'Status', 'Tertaut ke Buku'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function groupLoansReport(Carbon $start, Carbon $end): array
    {
        $loans = Loan::query()
            ->with(['member', 'items'])
            ->whereHas('member', fn ($q) => $q->where('is_group', true))
            ->whereBetween('loan_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('loan_date')
            ->get();

        $rows = $loans->map(fn (Loan $loan): array => [
            $loan->loan_date?->format('d/m/Y') ?? '-',
            $loan->member?->member_code ?? '-',
            $loan->member?->name ?? '-',
            $loan->member?->contact_person ?: '-',
            $loan->member?->class_name ?: '-',
            $loan->items->count(),
            $loan->items->where('return_status', ReturnStatus::Dipinjam)->count(),
        ]);

        return [
            'summary' => [
                'Transaksi Kelompok' => $loans->count(),
                'Total Buku Dipinjam' => $loans->sum(fn (Loan $l): int => $l->items->count()),
            ],
            'headings' => ['Tanggal Pinjam', 'Kode', 'Kelompok', 'Penanggung Jawab', 'Kelas', 'Total Buku', 'Masih Dipinjam'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function importAndHolidayAdjustments(Carbon $start, Carbon $end): array
    {
        $imports = ImportLog::query()
            ->with('user')
            ->whereBetween('created_at', [$start, $end])
            ->orderByDesc('created_at')
            ->get();

        $adjustedItems = LoanItem::query()
            ->with(['loan.member', 'copy.book'])
            ->whereNotNull('adjust_note')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $rows = collect();

        foreach ($imports as $log) {
            $rows->push([
                'Impor Data',
                $log->created_at?->format('d/m/Y H:i') ?? '-',
                $log->type?->label() ?? '-',
                $log->file_name ?: '-',
                "Berhasil: {$log->success_rows}, Gagal: {$log->failed_rows}",
                $log->user?->name ?? '-',
            ]);
        }

        foreach ($adjustedItems as $item) {
            $rows->push([
                'Penyesuaian Jatuh Tempo',
                $item->due_date?->format('d/m/Y') ?? '-',
                $item->copy?->barcode ?? '-',
                $item->copy?->book?->title ?? '-',
                ($item->due_date_original?->format('d/m/Y') ?? '-').' -> '.($item->due_date?->format('d/m/Y') ?? '-').' ('.$item->adjust_note.')',
                $item->loan?->member?->name ?? '-',
            ]);
        }

        return [
            'summary' => [
                'Riwayat Impor (Periode)' => $imports->count(),
                'Pinjaman Disesuaikan' => $adjustedItems->count(),
            ],
            'headings' => ['Jenis', 'Waktu / Jatuh Tempo', 'Tipe / Barcode', 'Berkas / Judul', 'Keterangan', 'Petugas / Anggota'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{summary: array<string, string|int>, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function movementsReport(Carbon $start, Carbon $end): array
    {
        $trackedTypes = [
            MovementType::Hilang->value,
            MovementType::Ditemukan->value,
            MovementType::PindahRak->value,
            MovementType::Perbaikan->value,
            MovementType::SelesaiPerbaikan->value,
        ];

        $movements = BookMovement::query()
            ->with(['copy.book', 'fromShelf', 'toShelf', 'user'])
            ->whereIn('movement_type', $trackedTypes)
            ->whereBetween('moved_at', [$start, $end])
            ->orderByDesc('moved_at')
            ->get();

        $rows = $movements->map(fn (BookMovement $m): array => [
            $m->moved_at?->format('d/m/Y H:i') ?? '-',
            $m->movement_type?->label() ?? '-',
            $m->copy?->barcode ?? '-',
            $m->copy?->book?->title ?? '-',
            ($m->fromShelf?->code ?? '-').' -> '.($m->toShelf?->code ?? '-'),
            $m->note ?: '-',
            $m->user?->name ?? '-',
        ]);

        return [
            'summary' => [
                'Total Pergerakan Tercatat' => $movements->count(),
                'Hilang / Ditemukan / Pindah Rak' => $movements->where('movement_type', MovementType::Hilang)->count()
                    .' / '.$movements->where('movement_type', MovementType::Ditemukan)->count()
                    .' / '.$movements->where('movement_type', MovementType::PindahRak)->count(),
            ],
            'headings' => ['Waktu', 'Jenis Pergerakan', 'Barcode', 'Judul Buku', 'Rak Asal -> Tujuan', 'Catatan', 'Petugas'],
            'rows' => $rows,
        ];
    }
}
