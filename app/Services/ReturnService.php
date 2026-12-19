<?php

namespace App\Services;

use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\MovementType;
use App\Enums\ReturnStatus;
use App\Models\ActivityLog;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\LoanItem;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class ReturnService
{
    public function __construct(
        private readonly FineCalculator $fineCalculator,
        private readonly MovementLogger $movementLogger,
        private readonly ReservationService $reservationService,
    ) {}

    /**
     * Process the return of a single borrowed copy and create an immutable fine snapshot if applicable.
     *
     * @return array{loan_item: LoanItem, fine: ?Fine, reservation: ?Reservation}
     */
    public function returnItem(
        LoanItem $item,
        User $actor,
        ReturnStatus $conditionStatus = ReturnStatus::Kembali,
        ?CarbonInterface $returnDate = null,
        float $damageOrAdminFee = 0,
        bool $payNow = false,
        ?string $note = null,
    ): array {
        if ($conditionStatus === ReturnStatus::Dipinjam) {
            throw new DomainException('Status pengembalian tidak valid.');
        }

        $effectiveDate = Carbon::instance($returnDate ?? today())->startOfDay();

        return DB::transaction(function () use ($item, $actor, $conditionStatus, $effectiveDate, $damageOrAdminFee, $payNow, $note): array {
            $lockedItem = LoanItem::query()
                ->with(['loan.member.memberType', 'copy.book'])
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedItem->return_status !== ReturnStatus::Dipinjam) {
                throw new DomainException('Eksemplar ini sudah dikembalikan sebelumnya.');
            }

            $copy = BookCopy::query()
                ->whereKey($lockedItem->copy_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedItem->update([
                'returned_at' => $effectiveDate->toDateString(),
                'return_status' => $conditionStatus,
            ]);

            $fine = $this->createFineSnapshotIfNeeded(
                $lockedItem,
                $conditionStatus,
                $effectiveDate,
                $damageOrAdminFee,
                $payNow,
                $note,
            );

            $movementType = match ($conditionStatus) {
                ReturnStatus::Kembali => MovementType::Kembali,
                ReturnStatus::Hilang => MovementType::Hilang,
                ReturnStatus::Rusak => MovementType::Perbaikan,
            };

            $this->movementLogger->record(
                $copy,
                $movementType,
                $actor,
                member: $lockedItem->loan->member,
                loanItemId: $lockedItem->id,
                note: $note,
            );

            $reservation = $conditionStatus === ReturnStatus::Kembali
                ? $this->reservationService->holdReturnedCopy($copy, $lockedItem, $actor)
                : null;

            ActivityLog::record(
                'loan.returned',
                "Pengembalian eksemplar {$copy->barcode} ({$conditionStatus->label()})".($fine ? ", denda Rp{$fine->amount}." : '.').($reservation ? " Eksemplar ditahan untuk reservasi #{$reservation->id}." : ''),
                $actor->id,
            );

            return [
                'loan_item' => $lockedItem->fresh(['loan.member', 'copy.book']),
                'fine' => $fine,
                'reservation' => $reservation,
            ];
        });
    }

    /**
     * Mark an unpaid fine as paid.
     */
    public function payFine(Fine $fine, User $actor, ?string $note = null): Fine
    {
        if ($fine->status !== FineStatus::BelumBayar) {
            throw new DomainException('Denda ini sudah diselesaikan sebelumnya.');
        }

        $fine->update([
            'status' => FineStatus::Lunas,
            'paid_at' => now(),
            'note' => $note ?? $fine->note,
        ]);

        ActivityLog::record(
            'fine.paid',
            "Pelunasan denda #{$fine->id} sebesar Rp{$fine->amount} untuk anggota #{$fine->member_id}.",
            $actor->id,
        );

        return $fine->fresh();
    }

    /**
     * Waive an unpaid fine with a mandatory audit reason.
     */
    public function waiveFine(Fine $fine, User $actor, string $reason): Fine
    {
        if ($fine->status !== FineStatus::BelumBayar) {
            throw new DomainException('Denda ini sudah diselesaikan sebelumnya.');
        }

        $trimmedReason = trim($reason);

        if ($trimmedReason === '') {
            throw new DomainException('Alasan pembebasan denda wajib diisi.');
        }

        $fine->update([
            'status' => FineStatus::Dibebaskan,
            'paid_at' => null,
            'note' => $trimmedReason,
        ]);

        ActivityLog::record(
            'fine.waived',
            "Pembebasan denda #{$fine->id} (Rp{$fine->amount}), alasan: {$trimmedReason}.",
            $actor->id,
        );

        return $fine->fresh();
    }

    /**
     * Build and persist an immutable fine snapshot according to return condition.
     */
    private function createFineSnapshotIfNeeded(
        LoanItem $item,
        ReturnStatus $conditionStatus,
        Carbon $returnDate,
        float $damageOrAdminFee,
        bool $payNow,
        ?string $note,
    ): ?Fine {
        $memberId = $item->loan->member_id;

        if ($conditionStatus === ReturnStatus::Kembali) {
            $calc = $this->fineCalculator->calculateLateFine($item, $returnDate);

            if ($calc['amount'] <= 0) {
                return null;
            }

            return Fine::query()->create([
                'loan_item_id' => $item->id,
                'member_id' => $memberId,
                'late_days' => $calc['late_days'],
                'rate_applied' => $calc['rate_applied'],
                'due_date_ref' => $item->due_date->toDateString(),
                'amount' => $calc['amount'],
                'reason' => FineReason::Terlambat,
                'status' => $payNow ? FineStatus::Lunas : FineStatus::BelumBayar,
                'paid_at' => $payNow ? now() : null,
                'note' => $note,
            ]);
        }

        if ($conditionStatus === ReturnStatus::Hilang) {
            $amount = $this->fineCalculator->calculateLostFine($item, $damageOrAdminFee);

            return Fine::query()->create([
                'loan_item_id' => $item->id,
                'member_id' => $memberId,
                'late_days' => 0,
                'rate_applied' => null,
                'due_date_ref' => $item->due_date->toDateString(),
                'amount' => $amount,
                'reason' => FineReason::Hilang,
                'status' => $payNow ? FineStatus::Lunas : FineStatus::BelumBayar,
                'paid_at' => $payNow ? now() : null,
                'note' => $note ?? 'Penggantian buku hilang',
            ]);
        }

        if ($damageOrAdminFee <= 0) {
            return null;
        }

        return Fine::query()->create([
            'loan_item_id' => $item->id,
            'member_id' => $memberId,
            'late_days' => 0,
            'rate_applied' => null,
            'due_date_ref' => $item->due_date->toDateString(),
            'amount' => round($damageOrAdminFee, 2),
            'reason' => FineReason::Rusak,
            'status' => $payNow ? FineStatus::Lunas : FineStatus::BelumBayar,
            'paid_at' => $payNow ? now() : null,
            'note' => $note ?? 'Denda kerusakan buku',
        ]);
    }
}
