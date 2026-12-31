<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Library Policy Settings (Fase 0 Baseline)
    |--------------------------------------------------------------------------
    |
    | Nilai default aturan operasional perpustakaan sesuai Rancangan Fase 0.
    | Pada Fase 1, nilai ini disinkronkan ke tabel `library_settings` melalui
    | seeder dan dapat diubah oleh Admin dari halaman Pengaturan.
    |
    */
    'defaults' => [
        'closed_weekdays' => '0',
        'due_date_mode' => 'geser',
        'renew_base' => 'tanggal_perpanjang',
        'max_unpaid_fine' => '10000',
        'reservation_hold_days' => '2',
        'visit_dedupe_minutes' => '30',
        'late_strike_limit' => '3',
        'late_strike_window_days' => '90',
        'suspend_days' => '7',
        'recalc_due_on_holiday' => '1',
        'notification_channel' => 'email',
        'due_reminder_days' => '2',
        'whatsapp_gateway_url' => 'https://api.fonnte.com/send',
        'whatsapp_api_token' => '',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Library Branding & Identity
    |--------------------------------------------------------------------------
    |
    | Identitas sekolah/perpustakaan yang tampil di header, katalog, portal,
    | kartu anggota, dan bukti pinjam. Dapat diubah dinamis di /admin/settings.
    |
    */
    'branding' => [
        'library_name' => 'Alpenliby',
        'library_subtitle' => 'Perpustakaan Sekolah',
        'library_address' => '',
        'library_phone' => '',
        'library_theme_color' => 'indigo',
        'library_logo_path' => '',
    ],
];
