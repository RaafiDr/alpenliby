<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Mail\MemberNotificationMail;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class RemindHolidayImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'library:remind-holiday-import';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ingatkan admin untuk mengimpor kalender libur tahun berikutnya';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $nextYear = now()->addYear()->year;

        $emails = User::query()
            ->where('role', Role::Admin->value)
            ->where('is_active', true)
            ->whereNotNull('email')
            ->pluck('email')
            ->all();

        $message = "Akhir tahun sudah dekat. Mohon periksa dan impor kalender hari libur tahun {$nextYear} melalui halaman Hari Libur. Hasil impor tetap perlu diperiksa petugas.";

        ActivityLog::record('holiday.import_reminder', "Pengingat impor kalender libur {$nextYear} dikirim ke admin.");

        if ($emails !== []) {
            try {
                Mail::to($emails)->send(new MemberNotificationMail(null, "Impor Kalender Libur {$nextYear}", $message));
            } catch (Throwable $exception) {
                $this->warn('Email pengingat gagal dikirim: '.$exception->getMessage());
            }
        } else {
            $this->warn('Tidak ada email admin aktif; pengingat hanya dicatat di log aktivitas.');
        }

        $this->info("Pengingat impor kalender libur {$nextYear} selesai diproses.");

        return self::SUCCESS;
    }
}
