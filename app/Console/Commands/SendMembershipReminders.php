<?php

namespace App\Console\Commands;

use App\Enums\MemberStatus;
use App\Models\Member;
use App\Services\MemberNotifier;
use Illuminate\Console\Command;

class SendMembershipReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:send-membership-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat H-30 masa berlaku kartu anggota';

    /**
     * Execute the console command.
     */
    public function handle(MemberNotifier $notifier): int
    {
        $members = Member::query()
            ->where('status', MemberStatus::Aktif->value)
            ->whereDate('expired_at', '>=', today()->toDateString())
            ->whereDate('expired_at', '<=', today()->addDays(30)->toDateString())
            ->orderBy('expired_at')
            ->get();

        $sent = 0;

        foreach ($members as $member) {
            if ($notifier->send($member, 'Masa Berlaku Kartu Anggota', "Masa berlaku kartu anggota Anda berakhir pada {$member->expired_at?->format('d/m/Y')}. Silakan perpanjang agar dapat terus meminjam.")) {
                $sent++;
            }
        }

        $this->info("Pengingat masa berlaku kartu terkirim untuk {$sent} anggota.");

        return self::SUCCESS;
    }
}
