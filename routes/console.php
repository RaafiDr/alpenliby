<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Job Otomatis Harian Perpustakaan
|--------------------------------------------------------------------------
|
| Urutan dijadwalkan agar proses maintenance (reservasi, keanggotaan, sanksi)
| selesai lebih dulu sebelum notifikasi pagi dikirim ke anggota.
|
*/
Schedule::command('library:expire-reservations')->dailyAt('00:30')->withoutOverlapping();
Schedule::command('library:deactivate-expired-members')->dailyAt('00:35')->withoutOverlapping();
Schedule::command('library:run-sanctions')->dailyAt('00:40')->withoutOverlapping();
Schedule::command('library:backup-database')->dailyAt('01:00')->withoutOverlapping();

Schedule::command('library:send-due-reminders')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('library:send-late-notices')->dailyAt('08:05')->withoutOverlapping();
Schedule::command('library:send-membership-reminders')->dailyAt('08:10')->withoutOverlapping();

Schedule::command('library:remind-holiday-import')->yearlyOn(12, 1, '08:00');
