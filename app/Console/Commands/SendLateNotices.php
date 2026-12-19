<?php

namespace App\Console\Commands;

use App\Enums\ReturnStatus;
use App\Models\LoanItem;
use App\Services\MemberNotifier;
use Illuminate\Console\Command;

class SendLateNotices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:send-late-notices';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim pemberitahuan keterlambatan kepada anggota';

    /**
     * Execute the console command.
     */
    public function handle(MemberNotifier $notifier): int
    {
        $items = LoanItem::query()
            ->with(['loan.member', 'copy.book'])
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->whereDate('due_date', '<', today()->toDateString())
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

            if ($notifier->send($member, 'Pemberitahuan Keterlambatan', "Buku berikut sudah melewati jatuh tempo: {$titles}. Segera kembalikan untuk menghindari denda dan sanksi.")) {
                $sent++;
            }
        }

        $this->info("Pemberitahuan keterlambatan terkirim untuk {$sent} anggota.");

        return self::SUCCESS;
    }
}
