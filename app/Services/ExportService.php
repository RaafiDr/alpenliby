<?php

namespace App\Services;

use App\Exports\BookRegisterExport;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Holiday;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\PurchaseRequest;
use App\Models\Visit;
use Illuminate\Support\Collection;

class ExportService
{
    /**
     * Get the supported export types and their Indonesian labels.
     *
     * @return array<string, string>
     */
    public function types(): array
    {
        return [
            'anggota' => 'Data Anggota',
            'buku' => 'Data Buku',
            'eksemplar' => 'Data Eksemplar',
            'pinjaman' => 'Transaksi Peminjaman',
            'denda' => 'Data Denda',
            'kunjungan' => 'Data Kunjungan',
            'usulan_pengadaan' => 'Usulan Pengadaan',
            'libur' => 'Kalender Hari Libur',
        ];
    }

    /**
     * Build the export payload for a type.
     *
     * @return array{title: string, filename: string, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    public function build(string $type): array
    {
        $payload = match ($type) {
            'anggota' => $this->members(),
            'buku' => $this->books(),
            'eksemplar' => $this->copies(),
            'pinjaman' => $this->loans(),
            'denda' => $this->fines(),
            'kunjungan' => $this->visits(),
            'usulan_pengadaan' => $this->purchaseRequests(),
            'libur' => $this->holidays(),
            default => abort(404, 'Jenis ekspor tidak dikenal.'),
        };

        return [
            ...$payload,
            'filename' => $type.'-'.now()->format('Ymd-His').'.xlsx',
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function members(): array
    {
        $rows = Member::query()
            ->with('memberType')
            ->orderBy('name')
            ->get()
            ->map(fn (Member $member): array => [
                $member->member_code,
                $member->name,
                $member->memberType?->name,
                $member->email,
                $member->phone,
                $member->address,
                $member->joined_at?->format('Y-m-d'),
                $member->expired_at?->format('Y-m-d'),
                $member->status?->label(),
                $member->class_name,
                $member->academic_year,
                $member->is_group ? 'Kelompok' : 'Individu',
                $member->contact_person,
            ]);

        return [
            'title' => 'Anggota',
            'headings' => ['Kode Anggota', 'Nama', 'Jenis Anggota', 'Email', 'Telepon', 'Alamat', 'Tanggal Daftar', 'Kadaluarsa', 'Status', 'Kelas', 'Tahun Ajaran', 'Tipe', 'Penanggung Jawab'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function books(): array
    {
        $rows = Book::query()
            ->with('category')
            ->withCount('copies')
            ->orderBy('id')
            ->get()
            ->values()
            ->map(function (Book $book, int $index): array {
                $entryDate = $book->entry_date ?? $book->created_at;
                $formattedDate = $entryDate !== null
                    ? $entryDate->locale('id')->translatedFormat('l, d F Y')
                    : '';

                $entryMonth = trim((string) $book->entry_month);
                if ($entryMonth === '' && $entryDate !== null) {
                    $entryMonth = $entryDate->locale('id')->translatedFormat('F');
                }

                return [
                    $index + 1,
                    $book->inventory_number ?: sprintf('%03d/%s', $index + 1, $entryDate?->format('Y') ?? now()->format('Y')),
                    $formattedDate,
                    $book->title,
                    $book->author,
                    $book->publish_city,
                    $book->publisher,
                    $book->year,
                    $book->isbn,
                    $book->copies_count,
                    $book->source,
                    $book->price !== null ? (float) $book->price : null,
                    $entryMonth,
                    $book->call_number,
                    $book->description ?: $book->category?->name,
                ];
            });

        return [
            'title' => 'Buku Induk '.now()->year,
            'headings' => BookRegisterExport::HEADINGS,
            'rows' => $rows,
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function copies(): array
    {
        $rows = BookCopy::query()
            ->with(['book', 'shelf'])
            ->orderBy('barcode')
            ->get()
            ->map(fn (BookCopy $copy): array => [
                $copy->barcode,
                $copy->book?->title,
                $copy->shelf?->code,
                $copy->location?->label(),
                $copy->condition_?->label(),
                $copy->status?->label(),
                $copy->label_printed_at?->format('Y-m-d H:i'),
            ]);

        return [
            'title' => 'Eksemplar',
            'headings' => ['Barcode', 'Judul', 'Rak', 'Lokasi', 'Kondisi', 'Status', 'Label Dicetak'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function loans(): array
    {
        $rows = LoanItem::query()
            ->with(['loan.member', 'copy.book'])
            ->orderByDesc('loan_id')
            ->orderBy('id')
            ->get()
            ->map(fn (LoanItem $item): array => [
                $item->loan_id,
                $item->loan?->loan_date?->format('Y-m-d'),
                $item->loan?->member?->name,
                $item->loan?->member?->member_code,
                $item->copy?->barcode,
                $item->copy?->book?->title,
                $item->due_date?->format('Y-m-d'),
                $item->due_date_original?->format('Y-m-d'),
                $item->renew_count,
                $item->return_status?->label(),
                $item->returned_at?->format('Y-m-d'),
            ]);

        return [
            'title' => 'Peminjaman',
            'headings' => ['ID Pinjam', 'Tanggal Pinjam', 'Anggota', 'Kode Anggota', 'Barcode', 'Judul', 'Jatuh Tempo', 'Jatuh Tempo Awal', 'Perpanjangan', 'Status', 'Tanggal Kembali'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function fines(): array
    {
        $rows = Fine::query()
            ->with(['member', 'loanItem.copy'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (Fine $fine): array => [
                $fine->id,
                $fine->member?->name,
                $fine->member?->member_code,
                $fine->loanItem?->copy?->barcode,
                $fine->reason?->label(),
                $fine->late_days,
                $fine->rate_applied,
                $fine->amount,
                $fine->status?->label(),
                $fine->paid_at?->format('Y-m-d H:i'),
                $fine->note,
            ]);

        return [
            'title' => 'Denda',
            'headings' => ['ID Denda', 'Anggota', 'Kode Anggota', 'Barcode', 'Alasan', 'Hari Terlambat', 'Tarif', 'Jumlah', 'Status', 'Dibayar Pada', 'Catatan'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function visits(): array
    {
        $rows = Visit::query()
            ->with('member')
            ->orderByDesc('visited_at')
            ->get()
            ->map(fn (Visit $visit): array => [
                $visit->visited_at?->format('Y-m-d'),
                $visit->visited_at?->format('H:i'),
                $visit->member?->name,
                $visit->member?->member_code,
                $visit->visitor_name,
                $visit->guest_institution,
                $visit->guest_position,
                $visit->displayPurpose(),
                $visit->method?->label(),
            ]);

        return [
            'title' => 'Kunjungan',
            'headings' => ['Tanggal', 'Jam', 'Anggota', 'Kode Anggota', 'Tamu', 'Instansi', 'Jabatan', 'Keperluan', 'Metode'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function purchaseRequests(): array
    {
        $rows = PurchaseRequest::query()
            ->with(['member', 'book'])
            ->orderByDesc('requested_at')
            ->get()
            ->map(fn (PurchaseRequest $request): array => [
                $request->id,
                $request->requested_at?->format('Y-m-d H:i'),
                $request->member?->name,
                $request->title,
                $request->author,
                $request->publisher,
                $request->isbn,
                $request->status?->label(),
                $request->note,
                $request->book?->title,
            ]);

        return [
            'title' => 'Usulan Pengadaan',
            'headings' => ['ID', 'Tanggal Usulan', 'Anggota', 'Judul', 'Pengarang', 'Penerbit', 'ISBN', 'Status', 'Catatan', 'Buku Tertaut'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{title: string, headings: array<int, string>, rows: Collection<int, array<int, mixed>>}
     */
    private function holidays(): array
    {
        $rows = Holiday::query()
            ->orderBy('date')
            ->get()
            ->map(fn (Holiday $holiday): array => [
                $holiday->date?->format('Y-m-d'),
                $holiday->name,
                $holiday->type?->label(),
                $holiday->source?->label(),
            ]);

        return [
            'title' => 'Hari Libur',
            'headings' => ['Tanggal', 'Nama', 'Jenis', 'Sumber'],
            'rows' => $rows,
        ];
    }
}
