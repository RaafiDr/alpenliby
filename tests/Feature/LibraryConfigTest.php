<?php

test('application uses Asia/Jakarta timezone and Indonesian locale', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(config('app.locale'))->toBe('id')
        ->and(config('app.fallback_locale'))->toBe('id')
        ->and(config('app.faker_locale'))->toBe('id_ID');
});

test('library default policy settings match phase 0 baseline', function () {
    expect(config('library.defaults'))->toBe([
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
    ]);
});
