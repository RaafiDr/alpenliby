<?php

namespace App\Console\Commands;

use App\Enums\ReturnStatus;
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
    protected $signature = 'library:send-due-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat H-1 sebelum jatuh tempo kepada anggota';

    /**
     * Execute the console command.
     */
    public function handle(MemberNotifier $notifier): int
    {
        $tomorrow = today()->addDay();

        $items = LoanItem::query()
            ->with(['loan.member', 'copy.book'])
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->whereDate('due_date', $tomorrow->toDateString())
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
                ->implode(', ');

            if ($notifier->send($member, 'Pengingat Jatuh Tempo', "Buku berikut akan jatuh tempo pada {$tomorrow->format('d/m/Y')}: {$titles}. Mohon kembalikan tepat waktu.")) {
                $sent++;
            }
        }

        $this->info("Pengingat jatuh tempo H-1 terkirim untuk {$sent} anggota.");

        return self::SUCCESS;
    }
}
