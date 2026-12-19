<?php

namespace App\Services;

use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\MemberStatus;
use App\Enums\MovementType;
use App\Enums\ReservationStatus;
use App\Enums\ReturnStatus;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public function __construct(
        private readonly HolidayService $holidayService,
        private readonly MovementLogger $movementLogger,
        private readonly MemberNotifier $notifier,
        private readonly LoanService $loanService,
    ) {}

    /**
     * Place a FIFO reservation for a title that currently has no available copy.
     */
    public function reserve(Member $member, Book $book, User $actor): Reservation
    {
        return DB::transaction(function () use ($member, $book, $actor): Reservation {
            $lockedMember = Member::query()
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedMember->status === MemberStatus::Suspend || ($lockedMember->suspended_until !== null && ! $lockedMember->suspended_until->isBefore(today()))) {
                throw new DomainException('Anggota sedang dalam masa suspend dan tidak dapat membuat reservasi.');
            }

            if ($lockedMember->status !== MemberStatus::Aktif) {
                throw new DomainException("Status anggota tidak aktif ({$lockedMember->status->label()}).");
            }

            if ($lockedMember->isExpired()) {
                throw new DomainException('Masa berlaku kartu anggota telah habis.');
            }

            $activeCopies = BookCopy::query()
                ->where('book_id', $book->id)
                ->where('location', '!=', CopyLocation::Dihapus->value)
                ->count();

            if ($activeCopies === 0) {
                throw new DomainException('Judul ini tidak memiliki eksemplar aktif untuk direservasi.');
            }

            $availableCopy = BookCopy::query()
                ->where('book_id', $book->id)
                ->where('status', CopyStatus::Tersedia->value)
                ->exists();

            if ($availableCopy) {
                throw new DomainException('Masih ada eksemplar tersedia. Reservasi hanya untuk judul yang seluruh eksemplarnya sedang dipinjam.');
            }

            $duplicate = Reservation::query()
                ->where('member_id', $lockedMember->id)
                ->where('book_id', $book->id)
                ->active()
                ->exists();

            if ($duplicate) {
                throw new DomainException('Anggota ini sudah memiliki reservasi aktif untuk judul tersebut.');
            }

            $stillBorrowing = LoanItem::query()
                ->whereHas('loan', fn ($query) => $query->where('member_id', $lockedMember->id))
                ->whereHas('copy', fn ($query) => $query->where('book_id', $book->id))
                ->where('return_status', ReturnStatus::Dipinjam->value)
                ->exists();

            if ($stillBorrowing) {
                throw new DomainException('Anggota masih meminjam eksemplar dari judul ini.');
            }

            $reservation = Reservation::query()->create([
                'member_id' => $lockedMember->id,
                'book_id' => $book->id,
                'copy_id' => null,
                'reserved_at' => now(),
                'hold_until' => null,
                'status' => ReservationStatus::Antre,
            ]);

            ActivityLog::record(
                'reservation.created',
                "Reservasi #{$reservation->id} untuk {$lockedMember->name} ({$lockedMember->member_code}) pada judul \"{$book->title}\".",
                $actor->id,
            );

            return $reservation->fresh(['member', 'book']);
        });
    }

    /**
     * Hold a just-returned copy for the first reservation in the FIFO queue.
     */
    public function holdReturnedCopy(BookCopy $copy, ?LoanItem $returnedItem, User $actor): ?Reservation
    {
        return DB::transaction(function () use ($copy, $returnedItem, $actor): ?Reservation {
            $lockedCopy = BookCopy::query()
                ->with('book')
                ->whereKey($copy->id)
                ->lockForUpdate()
                ->firstOrFail();

            $nextReservation = Reservation::query()
                ->with(['member', 'book'])
                ->where('book_id', $lockedCopy->book_id)
                ->where('status', ReservationStatus::Antre->value)
                ->orderBy('reserved_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if ($nextReservation === null) {
                return null;
            }

            $holdUntil = $this->addOpenDays(today(), $this->holdDays());

            $this->movementLogger->record(
                $lockedCopy,
                MovementType::TahanReservasi,
                $actor,
                member: $nextReservation->member,
                loanItemId: $returnedItem?->id,
                note: "Ditahan untuk reservasi #{$nextReservation->id} sampai {$holdUntil->format('d/m/Y')}.",
            );

            $nextReservation->update([
                'status' => ReservationStatus::SiapDiambil,
                'copy_id' => $lockedCopy->id,
                'hold_until' => $holdUntil->toDateString(),
            ]);

            $this->notifier->send(
                $nextReservation->member,
                'Reservasi Siap Diambil',
                "Buku \"{$nextReservation->book?->title}\" sudah tersedia dan ditahan untuk Anda sampai {$holdUntil->format('d/m/Y')}. Silakan ambil di meja sirkulasi.",
            );

            ActivityLog::record(
                'reservation.ready',
                "Reservasi #{$nextReservation->id} siap diambil, eksemplar {$lockedCopy->barcode} ditahan sampai {$holdUntil->format('d/m/Y')}.",
                $actor->id,
            );

            return $nextReservation->fresh(['member', 'book', 'copy']);
        });
    }

    /**
     * Convert a ready reservation into a loan for the reserving member.
     */
    public function pickup(Reservation $reservation, User $actor): Loan
    {
        return DB::transaction(function () use ($reservation, $actor): Loan {
            $lockedReservation = Reservation::query()
                ->with(['member.memberType', 'book', 'copy'])
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedReservation->isReady()) {
                throw new DomainException('Reservasi ini belum siap diambil.');
            }

            if ($lockedReservation->copy === null) {
                throw new DomainException('Eksemplar untuk reservasi ini tidak ditemukan.');
            }

            if ($lockedReservation->hold_until !== null && $lockedReservation->hold_until->isBefore(today())) {
                throw new DomainException('Masa pengambilan reservasi sudah habis.');
            }

            $loan = $this->loanService->borrow(
                $lockedReservation->member,
                [$lockedReservation->copy->id],
                $actor,
            );

            $lockedReservation->update(['status' => ReservationStatus::Selesai]);

            ActivityLog::record(
                'reservation.completed',
                "Reservasi #{$lockedReservation->id} diambil dan dikonversi menjadi pinjaman #{$loan->id}.",
                $actor->id,
            );

            return $loan;
        });
    }

    /**
     * Cancel an active reservation and release any held copy.
     */
    public function cancel(Reservation $reservation, User $actor, ?string $reason = null): Reservation
    {
        return $this->close($reservation, $actor, ReservationStatus::Dibatalkan, $reason);
    }

    /**
     * Mark a reservation as expired and release any held copy.
     */
    public function expire(Reservation $reservation, User $actor, ?string $reason = null): Reservation
    {
        return $this->close($reservation, $actor, ReservationStatus::Hangus, $reason);
    }

    /**
     * Expire every ready reservation whose pickup window has passed.
     */
    public function expireStaleHolds(User $actor, ?CarbonInterface $asOf = null): int
    {
        $date = Carbon::instance($asOf ?? today())->startOfDay();

        $stale = Reservation::query()
            ->where('status', ReservationStatus::SiapDiambil->value)
            ->whereNotNull('hold_until')
            ->whereDate('hold_until', '<', $date->toDateString())
            ->orderBy('hold_until')
            ->get();

        $expired = 0;

        foreach ($stale as $reservation) {
            $this->expire($reservation, $actor, 'Melewati batas waktu pengambilan.');
            $expired++;
        }

        return $expired;
    }

    /**
     * Add a number of library open days to a start date.
     */
    public function addOpenDays(CarbonInterface $start, int $days): Carbon
    {
        $cursor = Carbon::instance($start)->startOfDay();
        $target = max(1, $days);
        $counted = 0;

        while ($counted < $target) {
            $cursor->addDay();

            if (! $this->holidayService->isClosedDay($cursor)) {
                $counted++;
            }
        }

        return $cursor;
    }

    /**
     * Close an active reservation and hand the held copy to the next queue.
     */
    private function close(Reservation $reservation, User $actor, ReservationStatus $status, ?string $reason): Reservation
    {
        return DB::transaction(function () use ($reservation, $actor, $status, $reason): Reservation {
            $lockedReservation = Reservation::query()
                ->with(['member', 'book', 'copy'])
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedReservation->status->isActive()) {
                throw new DomainException('Reservasi ini sudah tidak aktif.');
            }

            $heldCopy = $lockedReservation->status === ReservationStatus::SiapDiambil
                ? $lockedReservation->copy
                : null;

            $lockedReservation->update(['status' => $status]);

            $detail = "Reservasi #{$lockedReservation->id} ditandai {$status->label()}";

            if ($reason !== null && trim($reason) !== '') {
                $detail .= ', alasan: '.trim($reason);
            }

            ActivityLog::record('reservation.'.$status->value, $detail.'.', $actor->id);

            if ($heldCopy !== null) {
                $this->releaseCopy($heldCopy, $actor);
            }

            return $lockedReservation->fresh(['member', 'book', 'copy']);
        });
    }

    /**
     * Release a held copy to the next queue or back to the shelf.
     */
    private function releaseCopy(BookCopy $copy, User $actor): void
    {
        $lockedCopy = BookCopy::query()
            ->with('book')
            ->whereKey($copy->id)
            ->lockForUpdate()
            ->first();

        if ($lockedCopy === null || $lockedCopy->status !== CopyStatus::Ditahan) {
            return;
        }

        $nextReservation = Reservation::query()
            ->with(['member', 'book'])
            ->where('book_id', $lockedCopy->book_id)
            ->where('status', ReservationStatus::Antre->value)
            ->orderBy('reserved_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($nextReservation === null) {
            $this->movementLogger->record(
                $lockedCopy,
                MovementType::Kembali,
                $actor,
                note: 'Reservasi selesai/dibatalkan; eksemplar kembali tersedia di rak.',
            );

            return;
        }

        $holdUntil = $this->addOpenDays(today(), $this->holdDays());

        $nextReservation->update([
            'status' => ReservationStatus::SiapDiambil,
            'copy_id' => $lockedCopy->id,
            'hold_until' => $holdUntil->toDateString(),
        ]);

        $this->notifier->send(
            $nextReservation->member,
            'Reservasi Siap Diambil',
            "Buku \"{$nextReservation->book?->title}\" sudah tersedia dan ditahan untuk Anda sampai {$holdUntil->format('d/m/Y')}. Silakan ambil di meja sirkulasi.",
        );

        ActivityLog::record(
            'reservation.ready',
            "Reservasi #{$nextReservation->id} siap diambil, eksemplar {$lockedCopy->barcode} dialihkan ke antrean berikutnya.",
            $actor->id,
        );
    }

    /**
     * Resolve the configured reservation hold window in open days.
     */
    private function holdDays(): int
    {
        return max(1, (int) (LibrarySetting::getValue('reservation_hold_days', '2') ?? '2'));
    }
}
