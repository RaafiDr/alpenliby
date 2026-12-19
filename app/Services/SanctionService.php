<?php

namespace App\Services;

use App\Enums\FineReason;
use App\Enums\MemberStatus;
use App\Enums\SanctionStatus;
use App\Enums\SanctionType;
use App\Models\ActivityLog;
use App\Models\Fine;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Models\MemberSanction;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SanctionService
{
    public function __construct(
        private readonly MemberNotifier $notifier,
    ) {}

    /**
     * Count on-time-failure strikes (late returns with open late days) in the configured window.
     *
     * Strikes that already led to a completed or revoked suspension are ignored so
     * the daily job does not immediately re-suspend a member for the same offence.
     */
    public function countLateStrikes(Member $member, ?CarbonInterface $asOf = null): int
    {
        $date = Carbon::instance($asOf ?? today())->startOfDay();
        $windowStart = $date->copy()->subDays($this->windowDays());

        $lastSuspension = $member->sanctions()
            ->where('type', SanctionType::Suspend->value)
            ->whereIn('status', [
                SanctionStatus::Berakhir->value,
                SanctionStatus::Dicabut->value,
            ])
            ->whereNotNull('end_date')
            ->orderByDesc('end_date')
            ->first();

        if ($lastSuspension?->end_date !== null) {
            $cutoff = $lastSuspension->end_date->copy()->addDay();

            if ($cutoff->greaterThan($windowStart)) {
                $windowStart = $cutoff;
            }
        }

        return Fine::query()
            ->where('member_id', $member->id)
            ->where('reason', FineReason::Terlambat->value)
            ->where('late_days', '>', 0)
            ->whereHas('loanItem', function ($query) use ($windowStart): void {
                $query->whereNotNull('returned_at')
                    ->whereDate('returned_at', '>=', $windowStart->toDateString());
            })
            ->count();
    }

    /**
     * Evaluate one member and create the appropriate progressive sanction.
     */
    public function evaluate(Member $member, ?CarbonInterface $asOf = null): ?MemberSanction
    {
        $date = Carbon::instance($asOf ?? today())->startOfDay();
        $strikes = $this->countLateStrikes($member, $date);

        if ($strikes <= 0) {
            return null;
        }

        $alreadySuspended = $member->sanctions()
            ->active()
            ->where('type', SanctionType::Suspend->value)
            ->exists();

        if ($strikes >= $this->strikeLimit()) {
            if ($alreadySuspended) {
                return null;
            }

            return $this->applySuspend(
                $member,
                "Terlambat {$strikes} kali dalam {$this->windowDays()} hari terakhir.",
                $date,
                null,
            );
        }

        $hasActiveWarning = $member->sanctions()
            ->active()
            ->where('type', SanctionType::Peringatan->value)
            ->exists();

        if ($hasActiveWarning) {
            return null;
        }

        return $this->applyWarning(
            $member,
            "Terlambat {$strikes} kali dalam {$this->windowDays()} hari terakhir.",
            $date,
        );
    }

    /**
     * Run the daily sanction calculation and reactivate expired suspensions.
     *
     * @return array{warnings: int, suspensions: int, reactivated: int}
     */
    public function runDaily(?CarbonInterface $asOf = null): array
    {
        $date = Carbon::instance($asOf ?? today())->startOfDay();

        $reactivated = $this->reactivateExpiredSuspensions($date);

        MemberSanction::query()
            ->where('type', SanctionType::Peringatan->value)
            ->active()
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<', $date->toDateString())
            ->update(['status' => SanctionStatus::Berakhir->value]);

        $windowStart = $date->copy()->subDays($this->windowDays());

        /** @var Collection<int, int> $memberIds */
        $memberIds = Fine::query()
            ->where('reason', FineReason::Terlambat->value)
            ->where('late_days', '>', 0)
            ->whereHas('loanItem', function ($query) use ($windowStart): void {
                $query->whereNotNull('returned_at')
                    ->whereDate('returned_at', '>=', $windowStart->toDateString());
            })
            ->distinct()
            ->pluck('member_id');

        $warnings = 0;
        $suspensions = 0;

        Member::query()
            ->whereIn('id', $memberIds)
            ->get()
            ->each(function (Member $member) use ($date, &$warnings, &$suspensions): void {
                $sanction = $this->evaluate($member, $date);

                if ($sanction?->type === SanctionType::Suspend) {
                    $suspensions++;
                } elseif ($sanction?->type === SanctionType::Peringatan) {
                    $warnings++;
                }
            });

        return [
            'warnings' => $warnings,
            'suspensions' => $suspensions,
            'reactivated' => $reactivated,
        ];
    }

    /**
     * Reactivate members whose suspension period has passed.
     */
    public function reactivateExpiredSuspensions(?CarbonInterface $asOf = null): int
    {
        $date = Carbon::instance($asOf ?? today())->startOfDay();

        $members = Member::query()
            ->where('status', MemberStatus::Suspend->value)
            ->whereNotNull('suspended_until')
            ->whereDate('suspended_until', '<', $date->toDateString())
            ->get();

        $reactivated = 0;

        foreach ($members as $member) {
            $member->sanctions()
                ->where('type', SanctionType::Suspend->value)
                ->active()
                ->whereNotNull('end_date')
                ->whereDate('end_date', '<', $date->toDateString())
                ->update(['status' => SanctionStatus::Berakhir->value]);

            $stillSuspended = $member->sanctions()
                ->where('type', SanctionType::Suspend->value)
                ->active()
                ->exists();

            if ($stillSuspended) {
                continue;
            }

            $member->update([
                'status' => MemberStatus::Aktif,
                'suspended_until' => null,
            ]);

            ActivityLog::record(
                'sanction.ended',
                "Masa suspend anggota {$member->name} ({$member->member_code}) berakhir; status diaktifkan kembali.",
            );

            $this->notifier->send(
                $member,
                'Masa Suspend Berakhir',
                'Masa suspend Anda telah berakhir. Anda sudah dapat meminjam buku kembali.',
            );

            $reactivated++;
        }

        return $reactivated;
    }

    /**
     * Revoke an active sanction with a mandatory audit reason.
     */
    public function revoke(MemberSanction $sanction, User $actor, string $reason): MemberSanction
    {
        $trimmedReason = trim($reason);

        if ($trimmedReason === '') {
            throw new DomainException('Alasan pencabutan sanksi wajib diisi.');
        }

        return DB::transaction(function () use ($sanction, $actor, $trimmedReason): MemberSanction {
            $lockedSanction = MemberSanction::query()
                ->with('member')
                ->whereKey($sanction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedSanction->status !== SanctionStatus::Aktif) {
                throw new DomainException('Sanksi ini sudah tidak aktif.');
            }

            $lockedSanction->update([
                'status' => SanctionStatus::Dicabut,
                'reason' => Str::limit(trim($lockedSanction->reason).' | Dicabut: '.$trimmedReason, 250, ''),
            ]);

            $member = $lockedSanction->member;

            if ($member !== null && $lockedSanction->type === SanctionType::Suspend) {
                $stillSuspended = $member->sanctions()
                    ->where('type', SanctionType::Suspend->value)
                    ->active()
                    ->exists();

                if (! $stillSuspended) {
                    $member->update([
                        'status' => MemberStatus::Aktif,
                        'suspended_until' => null,
                    ]);
                }
            }

            ActivityLog::record(
                'sanction.revoked',
                "Sanksi #{$lockedSanction->id} ({$lockedSanction->type->label()}) dicabut, alasan: {$trimmedReason}.",
                $actor->id,
            );

            return $lockedSanction->fresh(['member']);
        });
    }

    /**
     * Create a warning-level sanction.
     */
    private function applyWarning(Member $member, string $reason, Carbon $date): MemberSanction
    {
        $sanction = MemberSanction::query()->create([
            'member_id' => $member->id,
            'type' => SanctionType::Peringatan,
            'reason' => $reason,
            'start_date' => $date->toDateString(),
            'end_date' => $date->copy()->addDays($this->windowDays())->toDateString(),
            'auto_generated' => true,
            'status' => SanctionStatus::Aktif,
            'created_by' => null,
            'created_at' => now(),
        ]);

        ActivityLog::record(
            'sanction.warning',
            "Peringatan otomatis #{$sanction->id} untuk {$member->name}: {$reason}",
        );

        $this->notifier->send(
            $member,
            'Peringatan Keterlambatan',
            "{$reason} Mohon kembalikan buku tepat waktu agar tidak dikenakan suspend.",
        );

        return $sanction;
    }

    /**
     * Create a suspension-level sanction and update the member status.
     */
    private function applySuspend(Member $member, string $reason, Carbon $date, ?User $actor): MemberSanction
    {
        $endDate = $date->copy()->addDays($this->suspendDays());

        $sanction = MemberSanction::query()->create([
            'member_id' => $member->id,
            'type' => SanctionType::Suspend,
            'reason' => $reason,
            'start_date' => $date->toDateString(),
            'end_date' => $endDate->toDateString(),
            'auto_generated' => true,
            'status' => SanctionStatus::Aktif,
            'created_by' => $actor?->id,
            'created_at' => now(),
        ]);

        $member->update([
            'status' => MemberStatus::Suspend,
            'suspended_until' => $endDate->toDateString(),
        ]);

        ActivityLog::record(
            'sanction.suspended',
            "Suspend otomatis #{$sanction->id} untuk {$member->name} sampai {$endDate->format('d/m/Y')}: {$reason}",
            $actor?->id,
        );

        $this->notifier->send(
            $member,
            'Sanksi Suspend',
            "{$reason} Akun Anda disuspend sampai {$endDate->format('d/m/Y')}. Anda tetap dapat mengembalikan buku dan membayar denda.",
        );

        return $sanction;
    }

    /**
     * Resolve the strike limit setting.
     */
    private function strikeLimit(): int
    {
        return max(1, (int) (LibrarySetting::getValue('late_strike_limit', '3') ?? '3'));
    }

    /**
     * Resolve the strike evaluation window setting.
     */
    private function windowDays(): int
    {
        return max(1, (int) (LibrarySetting::getValue('late_strike_window_days', '90') ?? '90'));
    }

    /**
     * Resolve the automatic suspension duration setting.
     */
    private function suspendDays(): int
    {
        return max(1, (int) (LibrarySetting::getValue('suspend_days', '7') ?? '7'));
    }
}
