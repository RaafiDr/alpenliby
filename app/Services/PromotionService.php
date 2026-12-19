<?php

namespace App\Services;

use App\Enums\ImportType;
use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\Fine;
use App\Models\ImportLog;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PromotionService
{
    /**
     * Get member candidates by class and/or academic year.
     *
     * @return Collection<int, Member>
     */
    public function candidates(string $className = '', string $academicYear = ''): Collection
    {
        return Member::query()
            ->with('memberType')
            ->when($className !== '', fn ($query) => $query->where('class_name', $className))
            ->when($academicYear !== '', fn ($query) => $query->where('academic_year', $academicYear))
            ->orderBy('class_name')
            ->orderBy('name')
            ->get();
    }

    /**
     * Build a preview with blockers that prevent deactivation.
     *
     * @param  Collection<int, Member>  $members
     * @return Collection<int, array{member: Member, blockers: array<int, string>, can_deactivate: bool}>
     */
    public function preview(Collection $members): Collection
    {
        return $members->map(function (Member $member): array {
            $blockers = $this->blockers($member);

            return [
                'member' => $member,
                'blockers' => $blockers,
                'can_deactivate' => $blockers === [],
            ];
        });
    }

    /**
     * Promote selected members to a new class/academic year and extend their cards.
     *
     * @param  Collection<int, Member>  $members
     * @param  array{class_name?: ?string, academic_year?: ?string, expired_at?: ?string}  $data
     */
    public function promote(Collection $members, array $data, User $actor): ActivityLog
    {
        if ($members->isEmpty()) {
            throw new DomainException('Pilih minimal satu anggota untuk diproses.');
        }

        $before = $this->snapshot($members);
        $changes = [];

        DB::transaction(function () use ($members, $data, $before, &$changes): void {
            foreach ($members as $member) {
                $member->update([
                    'class_name' => $this->nullable($data['class_name'] ?? null) ?? $member->class_name,
                    'academic_year' => $this->nullable($data['academic_year'] ?? null) ?? $member->academic_year,
                    'expired_at' => $this->nullable($data['expired_at'] ?? null) ?? $member->expired_at?->toDateString(),
                ]);

                $changes[] = [
                    'id' => $member->id,
                    'class_name' => $member->class_name,
                    'academic_year' => $member->academic_year,
                    'expired_at' => $member->expired_at?->toDateString(),
                    'status' => $member->status?->value,
                ];
            }
        });

        return $this->recordBatch(
            'members.promoted',
            'promote',
            "Kenaikan kelas/tahun ajaran untuk {$members->count()} anggota.",
            $before,
            $changes,
            $actor,
        );
    }

    /**
     * Deactivate graduated members, refusing when loans or fines remain.
     *
     * @param  Collection<int, Member>  $members
     */
    public function graduate(Collection $members, User $actor): ActivityLog
    {
        if ($members->isEmpty()) {
            throw new DomainException('Pilih minimal satu anggota untuk diproses.');
        }

        $blocked = $members
            ->map(fn (Member $member): ?string => $this->blockers($member) === []
                ? null
                : "{$member->name} ({$member->member_code}): ".implode(', ', $this->blockers($member)))
            ->filter()
            ->values();

        if ($blocked->isNotEmpty()) {
            throw new DomainException('Tidak dapat menonaktifkan anggota berikut: '.$blocked->implode('; '));
        }

        $before = $this->snapshot($members);
        $changes = [];

        DB::transaction(function () use ($members, $before, &$changes): void {
            foreach ($members as $member) {
                $member->update(['status' => MemberStatus::Nonaktif]);

                $changes[] = [
                    'id' => $member->id,
                    'class_name' => $member->class_name,
                    'academic_year' => $member->academic_year,
                    'expired_at' => $member->expired_at?->toDateString(),
                    'status' => $member->status?->value,
                ];
            }
        });

        return $this->recordBatch(
            'members.graduated',
            'graduate',
            "Pelulusan/nonaktif massal untuk {$members->count()} anggota.",
            $before,
            $changes,
            $actor,
        );
    }

    /**
     * Undo a promotion batch while no new transaction exists.
     */
    public function undo(ActivityLog $batch, User $actor): int
    {
        $detail = $this->decodeBatch($batch);

        if ($detail === null || ($detail['before'] ?? []) === []) {
            throw new DomainException('Riwayat batch ini tidak dapat dibatalkan.');
        }

        if ($this->isUndone($batch)) {
            throw new DomainException('Batch ini sudah dibatalkan sebelumnya.');
        }

        if ($this->hasNewTransactions($batch, $detail['before'])) {
            throw new DomainException('Batch tidak dapat dibatalkan karena sudah ada transaksi baru untuk anggota terkait.');
        }

        $restored = 0;

        DB::transaction(function () use ($detail, &$restored): void {
            foreach ($detail['before'] as $snapshot) {
                $member = Member::query()->find($snapshot['id']);

                if ($member === null) {
                    continue;
                }

                $member->update([
                    'class_name' => $snapshot['class_name'],
                    'academic_year' => $snapshot['academic_year'],
                    'expired_at' => $snapshot['expired_at'],
                    'status' => $snapshot['status'],
                ]);

                $restored++;
            }
        });

        ActivityLog::record(
            'members.promotion_undone',
            json_encode([
                'source_log_id' => $batch->id,
                'batch_id' => $detail['batch_id'] ?? null,
                'restored' => $restored,
            ], JSON_UNESCAPED_UNICODE),
            $actor->id,
        );

        return $restored;
    }

    /**
     * Determine whether a batch has already been undone.
     */
    public function isUndone(ActivityLog $batch): bool
    {
        return ActivityLog::query()
            ->where('action', 'members.promotion_undone')
            ->where('detail', 'like', '%"source_log_id":'.$batch->id.'%')
            ->exists();
    }

    /**
     * Get the batch detail payload for display.
     *
     * @return array<string, mixed>|null
     */
    public function decodeBatch(ActivityLog $batch): ?array
    {
        $decoded = json_decode((string) $batch->detail, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Determine whether new transactions exist after a batch was saved.
     *
     * @param  array<int, array<string, mixed>>  $before
     */
    private function hasNewTransactions(ActivityLog $batch, array $before): bool
    {
        $memberIds = collect($before)->pluck('id')->all();
        $since = $batch->created_at;

        return Loan::query()
            ->whereIn('member_id', $memberIds)
            ->where('created_at', '>', $since)
            ->exists()
            || LoanItem::query()
                ->whereHas('loan', fn ($query) => $query->whereIn('member_id', $memberIds))
                ->whereNotNull('returned_at')
                ->where('returned_at', '>', $since)
                ->exists()
            || Fine::query()
                ->whereIn('member_id', $memberIds)
                ->whereNotNull('paid_at')
                ->where('paid_at', '>', $since)
                ->exists();
    }

    /**
     * Persist the batch audit record and import log entry.
     *
     * @param  array<int, array<string, mixed>>  $before
     * @param  array<int, array<string, mixed>>  $after
     */
    private function recordBatch(
        string $action,
        string $kind,
        string $description,
        array $before,
        array $after,
        User $actor,
    ): ActivityLog {
        $batchId = (string) Str::uuid();

        $log = ActivityLog::record(
            $action,
            json_encode([
                'batch_id' => $batchId,
                'kind' => $kind,
                'description' => $description,
                'before' => $before,
                'after' => $after,
            ], JSON_UNESCAPED_UNICODE),
            $actor->id,
        );

        ImportLog::query()->create([
            'type' => ImportType::KenaikanKelas,
            'file_name' => null,
            'total_rows' => count($before),
            'success_rows' => count($after),
            'failed_rows' => 0,
            'error_detail' => [
                'batch_id' => $batchId,
                'activity_log_id' => $log->id,
                'kind' => $kind,
            ],
            'user_id' => $actor->id,
            'created_at' => now(),
        ]);

        return $log;
    }

    /**
     * Capture member values before a change for undo support.
     *
     * @param  Collection<int, Member>  $members
     * @return array<int, array<string, mixed>>
     */
    private function snapshot(Collection $members): array
    {
        return $members->map(fn (Member $member): array => [
            'id' => $member->id,
            'name' => $member->name,
            'member_code' => $member->member_code,
            'class_name' => $member->class_name,
            'academic_year' => $member->academic_year,
            'expired_at' => $member->expired_at?->toDateString(),
            'status' => $member->status?->value,
        ])->values()->all();
    }

    /**
     * Describe why a member may not be deactivated.
     *
     * @return array<int, string>
     */
    private function blockers(Member $member): array
    {
        $blockers = [];
        $activeLoans = $member->activeLoanCount();

        if ($activeLoans > 0) {
            $blockers[] = "{$activeLoans} pinjaman aktif";
        }

        $unpaid = $member->unpaidFinesTotal();

        if ($unpaid > 0) {
            $blockers[] = 'denda belum lunas Rp'.number_format($unpaid, 0, ',', '.');
        }

        return $blockers;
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
