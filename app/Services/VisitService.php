<?php

namespace App\Services;

use App\Enums\MemberStatus;
use App\Enums\VisitMethod;
use App\Enums\VisitPurpose;
use App\Models\ActivityLog;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;

class VisitService
{
    /**
     * Record a visit for a member while deduplicating repeated scans in the configured window.
     *
     * @return array{visit: Visit, duplicate: bool, warning: ?string}
     */
    public function recordMember(
        Member $member,
        VisitPurpose $purpose = VisitPurpose::Baca,
        VisitMethod $method = VisitMethod::Qr,
        ?User $actor = null,
        ?CarbonInterface $visitedAt = null,
    ): array {
        $effectiveTime = Carbon::instance($visitedAt ?? now());

        $dedupeMinutes = (int) (LibrarySetting::getValue('visit_dedupe_minutes', '30') ?? '30');

        $existing = Visit::query()
            ->where('member_id', $member->id)
            ->where('visited_at', '>=', $effectiveTime->copy()->subMinutes($dedupeMinutes))
            ->latest('visited_at')
            ->first();

        if ($existing !== null) {
            return [
                'visit' => $existing,
                'duplicate' => true,
                'warning' => $this->memberWarning($member),
            ];
        }

        $visit = Visit::query()->create([
            'member_id' => $member->id,
            'visitor_name' => null,
            'visited_at' => $effectiveTime,
            'purpose' => $purpose,
            'method' => $method,
            'recorded_by' => $actor?->id,
        ]);

        return [
            'visit' => $visit->load('member'),
            'duplicate' => false,
            'warning' => $this->memberWarning($member),
        ];
    }

    /**
     * Record a manual visit for a non-member guest.
     */
    public function recordGuest(
        string $visitorName,
        VisitPurpose $purpose = VisitPurpose::Lainnya,
        ?User $actor = null,
        ?CarbonInterface $visitedAt = null,
        ?string $purposeNote = null,
        ?string $institution = null,
        ?string $position = null,
    ): Visit {
        $name = trim($visitorName);

        if ($name === '') {
            throw new DomainException('Nama tamu wajib diisi.');
        }

        $trimmedNote = trim((string) $purposeNote);
        $trimmedInstitution = trim((string) $institution);
        $trimmedPosition = trim((string) $position);

        return Visit::query()->create([
            'member_id' => null,
            'visitor_name' => $name,
            'guest_institution' => $trimmedInstitution !== '' ? $trimmedInstitution : null,
            'guest_position' => $trimmedPosition !== '' ? $trimmedPosition : null,
            'visited_at' => Carbon::instance($visitedAt ?? now()),
            'purpose' => $purpose,
            'purpose_note' => $trimmedNote !== '' ? $trimmedNote : null,
            'method' => VisitMethod::Manual,
            'recorded_by' => $actor?->id,
        ]);
    }

    /**
     * Record a manual or selected member visit and write an activity log entry.
     *
     * @return array{visit: Visit, duplicate: bool, warning: ?string, member: Member}
     */
    public function recordMemberVisit(
        Member $member,
        VisitPurpose $purpose = VisitPurpose::Baca,
        VisitMethod $method = VisitMethod::Manual,
        ?User $actor = null,
        ?CarbonInterface $visitedAt = null,
    ): array {
        $result = $this->recordMember($member, $purpose, $method, $actor, $visitedAt);

        ActivityLog::record(
            'visit.recorded',
            "Kunjungan anggota {$member->name} ({$member->member_code}) tercatat".($result['duplicate'] ? ' (duplikat 30 menit diabaikan).' : '.'),
            $actor?->id,
        );

        return [...$result, 'member' => $member];
    }

    /**
     * Resolve a scanned card code or member name and record the visit.
     *
     * @return array{visit: Visit, duplicate: bool, warning: ?string, member: Member}
     */
    public function recordScan(
        string $code,
        VisitPurpose $purpose = VisitPurpose::Baca,
        ?User $actor = null,
        ?CarbonInterface $visitedAt = null,
    ): array {
        $member = $this->findMember($code);

        if ($member === null) {
            throw new DomainException('Data anggota tidak ditemukan. Pindai QR kartu atau pilih nama dari daftar.');
        }

        $trimmed = trim($code);
        $isBarcode = preg_match('/^[A-Z]{2,10}-\d{4}-\d+$/', strtoupper($trimmed)) === 1;
        $matchedByName = $member->member_code !== $trimmed
            && $member->qr_token !== $trimmed
            && ! str_contains($trimmed, '/m/');
        $method = match (true) {
            $isBarcode => VisitMethod::Barcode,
            $matchedByName => VisitMethod::Manual,
            default => VisitMethod::Qr,
        };

        return $this->recordMemberVisit($member, $purpose, $method, $actor, $visitedAt);
    }

    /**
     * Find a member by member code, QR token (including /m/{token} URLs), or exact name.
     */
    public function findMember(string $code): ?Member
    {
        $trimmed = trim($code);

        if ($trimmed === '') {
            return null;
        }

        if (preg_match('#/(?:c|m)/([A-Za-z0-9_-]+)$#', $trimmed, $matches) === 1) {
            $trimmed = $matches[1];
        }

        $byCard = Member::query()
            ->where('member_code', $trimmed)
            ->orWhere('qr_token', $trimmed)
            ->first();

        if ($byCard !== null) {
            return $byCard;
        }

        return Member::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($trimmed)])
            ->first();
    }

    /**
     * Build a warning message for inactive or suspended members.
     */
    public function memberWarning(Member $member): ?string
    {
        if ($member->status === MemberStatus::Suspend) {
            return 'Anggota sedang dalam masa suspend. Kunjungan tetap dicatat.';
        }

        if ($member->status !== MemberStatus::Aktif) {
            return "Status anggota tidak aktif ({$member->status->label()}). Kunjungan tetap dicatat.";
        }

        if ($member->expired_at !== null && $member->expired_at->isBefore(today())) {
            return 'Masa berlaku kartu anggota sudah habis. Kunjungan tetap dicatat.';
        }

        return null;
    }
}
