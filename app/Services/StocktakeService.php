<?php

namespace App\Services;

use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\MovementType;
use App\Models\ActivityLog;
use App\Models\BookCopy;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class StocktakeService
{
    public function __construct(
        private readonly MovementLogger $movementLogger,
    ) {}

    /**
     * Compare scanned copy codes against the target shelf inventory.
     *
     * @param  array<int, string>  $codes
     * @return array{
     *     shelf: Shelf,
     *     scanned: array<int, string>,
     *     matched: array<int, BookCopy>,
     *     wrong_shelf: array<int, BookCopy>,
     *     unavailable: array<int, BookCopy>,
     *     unknown: array<int, string>,
     *     missing: array<int, BookCopy>
     * }
     */
    public function compare(Shelf $shelf, array $codes): array
    {
        $scanned = collect($codes)
            ->map(fn (mixed $code): string => trim((string) $code))
            ->filter(fn (string $code): bool => $code !== '')
            ->unique()
            ->values()
            ->all();

        $copies = BookCopy::query()
            ->with(['book', 'shelf'])
            ->where(function ($query) use ($scanned): void {
                $query->whereIn('barcode', $scanned)
                    ->orWhereIn('qr_token', $scanned);
            })
            ->get();

        $matched = [];
        $wrongShelf = [];
        $unavailable = [];

        foreach ($scanned as $code) {
            $copy = $copies->first(fn (BookCopy $candidate): bool => $candidate->barcode === $code || $candidate->qr_token === $code);

            if ($copy === null) {
                continue;
            }

            if ($copy->shelf_id !== $shelf->id) {
                $wrongShelf[] = $copy;

                continue;
            }

            if ($copy->location !== CopyLocation::DiRak || $copy->status !== CopyStatus::Tersedia) {
                $unavailable[] = $copy;

                continue;
            }

            $matched[] = $copy;
        }

        $foundCodes = collect($copies)
            ->flatMap(fn (BookCopy $copy): array => [$copy->barcode, $copy->qr_token])
            ->all();

        $unknown = array_values(array_filter(
            $scanned,
            fn (string $code): bool => ! in_array($code, $foundCodes, true),
        ));

        $missing = BookCopy::query()
            ->with(['book', 'shelf'])
            ->where('shelf_id', $shelf->id)
            ->where('location', CopyLocation::DiRak->value)
            ->where('status', CopyStatus::Tersedia->value)
            ->whereNotIn('barcode', $scanned)
            ->whereNotIn('qr_token', $scanned)
            ->orderBy('barcode')
            ->get()
            ->all();

        return [
            'shelf' => $shelf,
            'scanned' => $scanned,
            'matched' => $matched,
            'wrong_shelf' => $wrongShelf,
            'unavailable' => $unavailable,
            'unknown' => $unknown,
            'missing' => $missing,
        ];
    }

    /**
     * Apply selected stocktake resolutions (shelf move, lost) and record an audit trail.
     *
     * @param  array<int, string>  $codes
     * @return array<string, mixed>
     */
    public function process(Shelf $shelf, array $codes, bool $moveWrongShelf, bool $markMissing, User $actor): array
    {
        $result = $this->compare($shelf, $codes);
        $moved = 0;
        $lost = 0;

        DB::transaction(function () use ($result, $shelf, $moveWrongShelf, $markMissing, $actor, &$moved, &$lost): void {
            if ($moveWrongShelf) {
                foreach ($result['wrong_shelf'] as $copy) {
                    $this->movementLogger->record(
                        $copy,
                        MovementType::PindahRak,
                        $actor,
                        $shelf,
                        note: "Stok opname: dipindahkan ke rak {$shelf->code}.",
                    );
                    $moved++;
                }
            }

            if ($markMissing) {
                foreach ($result['missing'] as $copy) {
                    $this->movementLogger->record(
                        $copy,
                        MovementType::Hilang,
                        $actor,
                        note: "Stok opname: tidak ditemukan di rak {$shelf->code}.",
                    );
                    $lost++;
                }
            }
        });

        ActivityLog::record(
            'stocktake.processed',
            "Stok opname rak {$shelf->code}: ".count($result['scanned']).' discan, '.count($result['matched']).' cocok, '.count($result['wrong_shelf'])." salah rak, {$moved} dipindah, ".count($result['missing'])." tidak ditemukan, {$lost} ditandai hilang.",
            $actor->id,
        );

        return [...$result, 'moved' => $moved, 'lost' => $lost];
    }
}
