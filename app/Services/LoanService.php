<?php

namespace App\Services;

use App\Enums\CopyCondition;
use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\MemberStatus;
use App\Enums\MovementType;
use App\Enums\ReservationStatus;
use App\Enums\ReturnStatus;
use App\Models\ActivityLog;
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

class LoanService
{
    public function __construct(
        private readonly DueDateCalculator $dueDateCalculator,
        private readonly MovementLogger $movementLogger,
    ) {}

    /**
     * Borrow one or more physical book copies for a member inside a locked DB transaction.
     *
     * @param  array<int, int>  $copyIds
     */
    public function borrow(Member $member, array $copyIds, User $actor, ?CarbonInterface $loanDate = null): Loan
    {
        $uniqueCopyIds = array_values(array_unique(array_map('intval', $copyIds)));
        sort($uniqueCopyIds);

        if ($uniqueCopyIds === []) {
            throw new DomainException('Pilih minimal satu eksemplar buku untuk dipinjam.');
        }

        $effectiveDate = Carbon::instance($loanDate ?? today())->startOfDay();
        $this->validateMemberEligibility($member, count($uniqueCopyIds), $effectiveDate);

        return DB::transaction(function () use ($member, $uniqueCopyIds, $actor, $effectiveDate): Loan {
            $lockedMember = Member::query()
                ->with('memberType')
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->validateMemberEligibility($lockedMember, count($uniqueCopyIds), $effectiveDate);

            $copies = [];
            $heldReservations = [];
            foreach ($uniqueCopyIds as $copyId) {
                $copy = BookCopy::query()
                    ->with('book.category')
                    ->whereKey($copyId)
                    ->lockForUpdate()
                    ->first();

                if ($copy === null || $copy->location === CopyLocation::Dihapus) {
                    throw new DomainException('Eksemplar buku tidak ditemukan atau sudah dihapus.');
                }

                $heldReservation = null;

                if ($copy->status === CopyStatus::Ditahan) {
                    $heldReservation = Reservation::query()
                        ->where('copy_id', $copy->id)
                        ->where('member_id', $lockedMember->id)
                        ->where('status', ReservationStatus::SiapDiambil->value)
                        ->first();

                    if ($heldReservation === null) {
                        throw new DomainException("Eksemplar {$copy->barcode} sedang ditahan untuk reservasi anggota lain.");
                    }

                    if ($heldReservation->hold_until !== null && $heldReservation->hold_until->isBefore(today())) {
                        throw new DomainException("Masa pengambilan reservasi eksemplar {$copy->barcode} sudah habis.");
                    }
                }

                if ($copy->condition_ !== CopyCondition::Baik) {
                    throw new DomainException("Eksemplar {$copy->barcode} tidak dalam kondisi baik untuk dipinjam.");
                }

                if ($heldReservation === null && $copy->status !== CopyStatus::Tersedia) {
                    throw new DomainException("Eksemplar {$copy->barcode} tidak tersedia untuk dipinjam ({$copy->status->label()}).");
                }

                if ($copy->book?->category?->is_reference) {
                    throw new DomainException("Buku \"{$copy->book->title}\" termasuk kategori Referensi dan tidak boleh dibawa pulang.");
                }

                $copies[] = $copy;

                if ($heldReservation !== null) {
                    $heldReservations[$copy->id] = $heldReservation;
                }
            }

            $dueDate = $this->dueDateCalculator->calculate($effectiveDate, $lockedMember->memberType->loan_days);

            $loan = Loan::query()->create([
                'member_id' => $lockedMember->id,
                'user_id' => $actor->id,
                'loan_date' => $effectiveDate->toDateString(),
                'created_at' => now(),
            ]);

            foreach ($copies as $copy) {
                $loanItem = LoanItem::query()->create([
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
                    member: $lockedMember,
                    loanItemId: $loanItem->id,
                    note: "Jatuh tempo {$dueDate->format('d/m/Y')}.",
                );

                if (isset($heldReservations[$copy->id])) {
                    $heldReservations[$copy->id]->update(['status' => ReservationStatus::Selesai]);
                }
            }

            ActivityLog::record(
                'loan.created',
                "Peminjaman #{$loan->id} untuk {$lockedMember->name} ({$lockedMember->member_code}), ".count($copies).' buku.',
                $actor->id,
            );

            return $loan->load(['member.memberType', 'items.copy.book']);
        });
    }

    /**
     * Validate member status, expiration, unpaid fine limit, and remaining loan quota.
     */
    private function validateMemberEligibility(Member $member, int $requestedCount, Carbon $effectiveDate): void
    {
        if ($member->trashed()) {
            throw new DomainException('Data anggota sudah dihapus.');
        }

        if ($member->status === MemberStatus::Suspend || ($member->suspended_until !== null && ! $member->suspended_until->isBefore($effectiveDate))) {
            throw new DomainException('Anggota sedang dalam masa suspend dan tidak dapat meminjam.');
        }

        if ($member->status !== MemberStatus::Aktif) {
            throw new DomainException("Status anggota tidak aktif ({$member->status->label()}).");
        }

        if ($member->expired_at !== null && $member->expired_at->isBefore($effectiveDate)) {
            throw new DomainException('Masa berlaku kartu anggota telah habis.');
        }

        $maxUnpaidFine = (float) (LibrarySetting::getValue('max_unpaid_fine', '10000') ?? '10000');
        $unpaidTotal = $member->unpaidFinesTotal();

        if ($unpaidTotal > $maxUnpaidFine) {
            throw new DomainException('Anggota memiliki denda belum lunas melebihi batas (Rp'.number_format($unpaidTotal, 0, ',', '.').').');
        }

        $activeCount = $member->activeLoanCount();
        $maxLoans = $member->memberType->max_loans;

        if (($activeCount + $requestedCount) > $maxLoans) {
            $remaining = max(0, $maxLoans - $activeCount);

            throw new DomainException("Melebihi batas kuota pinjam ({$maxLoans} buku). Sisa kuota saat ini: {$remaining} buku.");
        }
    }
}
