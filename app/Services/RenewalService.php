<?php

namespace App\Services;

use App\Enums\MemberStatus;
use App\Enums\ReservationStatus;
use App\Enums\ReturnStatus;
use App\Models\ActivityLog;
use App\Models\LibrarySetting;
use App\Models\LoanItem;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;

class RenewalService
{
    public function __construct(
        private readonly DueDateCalculator $dueDateCalculator,
    ) {}

    /**
     * Renew an active loan item after validating all circulation rules.
     */
    public function renew(LoanItem $item, User $actor, ?CarbonInterface $renewDate = null): LoanItem
    {
        $effectiveDate = Carbon::instance($renewDate ?? today())->startOfDay();

        return DB::transaction(function () use ($item, $actor, $effectiveDate): LoanItem {
            $lockedItem = LoanItem::query()
                ->with(['loan.member.memberType', 'copy.book'])
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedItem->return_status !== ReturnStatus::Dipinjam) {
                throw new DomainException('Eksemplar ini sudah dikembalikan dan tidak dapat diperpanjang.');
            }

            if ($lockedItem->due_date->isBefore($effectiveDate)) {
                throw new DomainException('Buku sudah melewati jatuh tempo dan tidak dapat diperpanjang.');
            }

            $member = $lockedItem->loan->member;

            if ($member === null) {
                throw new DomainException('Data anggota peminjam tidak ditemukan.');
            }

            if ($member->status === MemberStatus::Suspend || ($member->suspended_until !== null && ! $member->suspended_until->isBefore($effectiveDate))) {
                throw new DomainException('Anggota sedang dalam masa suspend dan tidak dapat memperpanjang pinjaman.');
            }

            $maxRenewals = (int) ($member->memberType?->max_renewals ?? 0);

            if ($lockedItem->renew_count >= $maxRenewals) {
                throw new DomainException("Batas perpanjangan untuk jenis anggota ini sudah tercapai ({$maxRenewals} kali).");
            }

            $bookId = $lockedItem->copy?->book_id;

            if ($bookId !== null) {
                $hasQueue = Reservation::query()
                    ->where('book_id', $bookId)
                    ->whereIn('status', [ReservationStatus::Antre->value, ReservationStatus::SiapDiambil->value])
                    ->where('member_id', '!=', $member->id)
                    ->exists();

                if ($hasQueue) {
                    throw new DomainException('Buku ini sedang direservasi anggota lain sehingga tidak dapat diperpanjang.');
                }
            }

            $renewBase = LibrarySetting::getValue('renew_base', 'tanggal_perpanjang') ?? 'tanggal_perpanjang';
            $baseDate = $renewBase === 'jatuh_tempo_lama' ? $lockedItem->due_date : $effectiveDate;
            $loanDays = (int) ($member->memberType?->loan_days ?? 0);
            $newDueDate = $this->dueDateCalculator->calculate($baseDate, max(1, $loanDays));

            $lockedItem->update([
                'due_date' => $newDueDate->toDateString(),
                'renew_count' => $lockedItem->renew_count + 1,
                'adjust_note' => "Diperpanjang pada {$effectiveDate->format('d/m/Y')}.",
            ]);

            ActivityLog::record(
                'loan.renewed',
                "Perpanjangan pinjaman #{$lockedItem->id} ({$lockedItem->copy?->barcode}) untuk {$member->name} sampai {$newDueDate->format('d/m/Y')}.",
                $actor->id,
            );

            return $lockedItem->fresh(['loan.member.memberType', 'copy.book']);
        });
    }
}
