<?php

namespace App\Services;

use App\Enums\PurchaseRequestStatus;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Member;
use App\Models\PurchaseRequest;
use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;

class PurchaseRequestService
{
    public function __construct(
        private readonly MemberNotifier $notifier,
    ) {}

    /**
     * Find catalog books with a matching title or ISBN.
     *
     * @return Collection<int, Book>
     */
    public function duplicateMatches(string $title, ?string $isbn = null): Collection
    {
        $normalizedTitle = mb_strtolower(trim($title));
        $normalizedIsbn = $isbn !== null ? preg_replace('/[^0-9Xx]/', '', $isbn) : '';

        return Book::query()
            ->where(function ($query) use ($normalizedTitle, $normalizedIsbn): void {
                if ($normalizedTitle !== '') {
                    $query->whereRaw('LOWER(title) = ?', [$normalizedTitle]);
                }

                if ($normalizedIsbn !== null && $normalizedIsbn !== '') {
                    $query->orWhereRaw("REPLACE(REPLACE(isbn, '-', ''), ' ', '') = ?", [$normalizedIsbn]);
                }
            })
            ->get();
    }

    /**
     * Create a purchase suggestion and flag catalog duplicates.
     *
     * @param  array{title: string, author?: ?string, publisher?: ?string, isbn?: ?string, reason?: ?string}  $data
     * @return array{request: PurchaseRequest, duplicates: Collection<int, Book>}
     */
    public function create(array $data, ?Member $member, ?User $actor): array
    {
        $title = trim((string) ($data['title'] ?? ''));

        if ($title === '') {
            throw new DomainException('Judul buku yang diusulkan wajib diisi.');
        }

        $isbn = isset($data['isbn']) ? trim((string) $data['isbn']) : null;
        $duplicates = $this->duplicateMatches($title, $isbn);

        $request = PurchaseRequest::query()->create([
            'member_id' => $member?->id,
            'title' => $title,
            'author' => $this->nullableValue($data['author'] ?? null),
            'publisher' => $this->nullableValue($data['publisher'] ?? null),
            'isbn' => $isbn !== '' ? $isbn : null,
            'reason' => $this->nullableValue($data['reason'] ?? null),
            'status' => PurchaseRequestStatus::Baru,
            'requested_at' => now(),
        ]);

        ActivityLog::record(
            'purchase_request.created',
            "Usulan pengadaan \"{$title}\" dari ".($member?->name ?? 'petugas').'.',
            $actor?->id,
        );

        return [
            'request' => $request->load(['member', 'book']),
            'duplicates' => $duplicates,
        ];
    }

    /**
     * Move a purchase request through its workflow and notify the requester.
     */
    public function transition(
        PurchaseRequest $request,
        PurchaseRequestStatus $status,
        User $actor,
        ?Book $book = null,
        ?string $note = null,
    ): PurchaseRequest {
        if (! in_array($status, $request->status->nextStatuses(), true)) {
            throw new DomainException("Status usulan tidak dapat diubah dari {$request->status->label()} ke {$status->label()}.");
        }

        $trimmedNote = $note !== null ? trim($note) : null;

        if ($status === PurchaseRequestStatus::Ditolak && ($trimmedNote === null || $trimmedNote === '')) {
            throw new DomainException('Catatan alasan wajib diisi saat menolak usulan.');
        }

        $request->update([
            'status' => $status,
            'processed_by' => $actor->id,
            'note' => $trimmedNote !== null && $trimmedNote !== '' ? $trimmedNote : $request->note,
            'book_id' => $book?->id ?? $request->book_id,
        ]);

        if ($request->member !== null) {
            $this->notifier->send(
                $request->member,
                'Pembaruan Usulan Buku',
                "Usulan buku \"{$request->title}\" kini berstatus {$status->label()}.".($trimmedNote !== null && $trimmedNote !== '' ? " Catatan: {$trimmedNote}" : ''),
            );
        }

        ActivityLog::record(
            'purchase_request.updated',
            "Usulan pengadaan \"{$request->title}\" diubah menjadi {$status->label()}.",
            $actor->id,
        );

        return $request->fresh(['member', 'book', 'processor']);
    }

    /**
     * Convert empty strings to null for optional columns.
     */
    private function nullableValue(mixed $value): ?string
    {
        $trimmed = $value !== null ? trim((string) $value) : '';

        return $trimmed === '' ? null : $trimmed;
    }
}
