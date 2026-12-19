<?php

namespace App\Console\Commands;

use App\Enums\MemberStatus;
use App\Models\ActivityLog;
use App\Models\Member;
use Illuminate\Console\Command;

class DeactivateExpiredMembers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:deactivate-expired-members';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Nonaktifkan anggota yang masa berlaku kartunya sudah habis';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $members = Member::query()
            ->where('status', MemberStatus::Aktif->value)
            ->whereDate('expired_at', '<', today()->toDateString())
            ->get();

        foreach ($members as $member) {
            $member->update(['status' => MemberStatus::Nonaktif]);

            ActivityLog::record(
                'member.expired',
                "Keanggotaan {$member->name} ({$member->member_code}) dinonaktifkan otomatis karena masa berlaku habis pada {$member->expired_at?->format('d/m/Y')}.",
            );
        }

        $this->info("{$members->count()} anggota kedaluwarsa dinonaktifkan.");

        return self::SUCCESS;
    }
}
