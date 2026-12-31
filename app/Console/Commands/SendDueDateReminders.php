<?php

namespace App\Console\Commands;

use App\Enums\ReturnStatus;
use App\Models\ActivityLog;
use App\Models\LibrarySetting;
use App\Models\LoanItem;
use App\Services\MemberNotifier;
use Illuminate\Console\Command;

class SendDueDateReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:send-due-reminders {--days= : Override jumlah hari sebelum jatuh tempo (default dari pengaturan H-2)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat jatuh tempo (default H-2) kepada anggota via Email atau WhatsApp Gateway';

    /**
     * Execute the console command.
     */
    public function handle(MemberNotifier $notifier): int
    {
        $configuredDays = (int) (LibrarySetting::getValue('due_reminder_days', '2') ?? '2');
        $daysOption = $this->option('days');
        $daysBefore = max(1, $daysOption !== null && $daysOption !== '' ? (int) $daysOption : $configuredDays);

        $targetDate = today()->addDays($daysBefore);

        $items = LoanItem::query()
            ->with(['loan.member', 'copy.book'])
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->whereDate('due_date', $targetDate->toDateString())
            ->get();

        $sent = 0;

        foreach ($items->groupBy(fn (LoanItem $item): int => (int) $item->loan?->member_id) as $memberItems) {
            $member = $memberItems->first()?->loan?->member;

            if ($member === null) {
                continue;
            }

            $titles = $memberItems
                ->map(fn (LoanItem $item): string => $item->copy?->book?->title ?? $item->copy?->barcode ?? '-')
                ->unique()
                ->implode("\n- ");

            $message = MemberNotifier::buildDueReminderMessage($member, $titles, $targetDate, $daysBefore);

            if ($notifier->send($member, "Pengingat Jatuh Tempo (H-{$daysBefore})", $message)) {
                $sent++;
            }
        }

        if ($sent > 0) {
            ActivityLog::record(
                'reminder.due_sent',
                "Pengingat jatuh tempo H-{$daysBefore} terkirim untuk {$sent} anggota.",
            );
        }

        $this->info("Pengingat jatuh tempo H-{$daysBefore} terkirim untuk {$sent} anggota.");

        return self::SUCCESS;
    }
}
