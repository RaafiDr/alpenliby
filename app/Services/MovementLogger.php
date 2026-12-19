<?php

namespace App\Services;

use App\Enums\CopyCondition;
use App\Enums\CopyStatus;
use App\Enums\MovementType;
use App\Models\BookCopy;
use App\Models\BookMovement;
use App\Models\Member;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MovementLogger
{
    /**
     * Record an append-only copy movement and synchronize current copy location/status.
     */
    public function record(
        BookCopy $copy,
        MovementType $type,
        User $actor,
        ?Shelf $toShelf = null,
        ?Member $member = null,
        ?int $loanItemId = null,
        ?string $note = null,
    ): BookMovement {
        return DB::transaction(function () use ($copy, $type, $actor, $toShelf, $member, $loanItemId, $note): BookMovement {
            $fromShelfId = $copy->shelf_id;
            $resolvedToShelfId = $toShelf?->id;

            if ($resolvedToShelfId === null && in_array($type, [MovementType::Masuk, MovementType::Kembali, MovementType::SelesaiPerbaikan, MovementType::Ditemukan], true)) {
                $resolvedToShelfId = $copy->shelf_id;
            }

            $movement = BookMovement::query()->create([
                'copy_id' => $copy->id,
                'moved_at' => now(),
                'movement_type' => $type,
                'from_shelf_id' => $fromShelfId,
                'to_shelf_id' => $resolvedToShelfId,
                'member_id' => $member?->id,
                'loan_item_id' => $loanItemId,
                'user_id' => $actor->id,
                'note' => $note,
            ]);

            $copy->location = $type->targetLocation();

            if ($type === MovementType::PindahRak && $toShelf !== null) {
                $copy->shelf_id = $toShelf->id;
            }

            match ($type) {
                MovementType::Masuk, MovementType::Kembali, MovementType::SelesaiPerbaikan, MovementType::Ditemukan => $this->markAvailable($copy),
                MovementType::Pinjam => $copy->status = CopyStatus::Dipinjam,
                MovementType::TahanReservasi => $copy->status = CopyStatus::Ditahan,
                MovementType::Perbaikan => $this->markRepair($copy),
                MovementType::Hilang => $this->markLost($copy),
                MovementType::Dihapus => $copy->status = CopyStatus::Nonaktif,
                MovementType::PindahRak => null,
            };

            $copy->save();

            return $movement;
        });
    }

    /**
     * Mark copy as available and in good condition.
     */
    private function markAvailable(BookCopy $copy): void
    {
        $copy->status = CopyStatus::Tersedia;
        $copy->condition_ = CopyCondition::Baik;
    }

    /**
     * Mark copy as inactive while undergoing repair.
     */
    private function markRepair(BookCopy $copy): void
    {
        $copy->status = CopyStatus::Nonaktif;
        $copy->condition_ = CopyCondition::Rusak;
    }

    /**
     * Mark copy as lost and inactive.
     */
    private function markLost(BookCopy $copy): void
    {
        $copy->status = CopyStatus::Nonaktif;
        $copy->condition_ = CopyCondition::Hilang;
    }
}
