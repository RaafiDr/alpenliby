<?php

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\LibraryHour;
use App\Models\LibrarySetting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('inactive user cannot authenticate', function (): void {
    $user = User::factory()->petugas()->inactive()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('deactivated authenticated user is logged out when accessing protected routes', function (): void {
    $user = User::factory()->petugas()->create();

    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $response = $this->get('/admin');

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});

test('role access control separates anggota, petugas, and admin routes', function (): void {
    $anggota = User::factory()->create(['role' => Role::Anggota]);
    $petugas = User::factory()->petugas()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($anggota)->get('/admin')->assertForbidden();
    $this->actingAs($anggota)->get('/admin/users')->assertForbidden();
    $this->actingAs($anggota)->get('/admin/settings')->assertForbidden();
    $this->actingAs($anggota)->get('/admin/hours')->assertForbidden();
    $this->actingAs($anggota)->get('/portal')->assertOk();

    $this->actingAs($petugas)->get('/admin')->assertOk();
    $this->actingAs($petugas)->get('/admin/users')->assertForbidden();
    $this->actingAs($petugas)->get('/admin/settings')->assertForbidden();
    $this->actingAs($petugas)->get('/admin/hours')->assertForbidden();
    $this->actingAs($petugas)->get('/portal')->assertForbidden();

    $this->actingAs($admin)->get('/admin')->assertOk();
    $this->actingAs($admin)->get('/admin/users')->assertOk();
    $this->actingAs($admin)->get('/admin/settings')->assertOk();
    $this->actingAs($admin)->get('/admin/hours')->assertOk();
});

test('dashboard redirects staff to admin dashboard and members to portal', function (): void {
    $petugas = User::factory()->petugas()->create();
    $anggota = User::factory()->create();

    $this->actingAs($petugas)
        ->get('/dashboard')
        ->assertRedirect(route('admin.dashboard'));

    $this->actingAs($anggota)
        ->get('/dashboard')
        ->assertRedirect(route('portal.dashboard'));
});

test('admin can create, update, and delete users while protected against self-lockout', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/admin/users', [
            'name' => 'Petugas Baru',
            'email' => 'baru@alpenliby.test',
            'role' => Role::Petugas->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'));

    $created = User::query()->where('email', 'baru@alpenliby.test')->first();
    expect($created)->not->toBeNull()
        ->and($created->role)->toBe(Role::Petugas)
        ->and($created->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->put("/admin/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => Role::Petugas->value,
            'is_active' => '0',
        ])
        ->assertSessionHasErrors('role');

    $this->actingAs($admin)
        ->delete("/admin/users/{$admin->id}")
        ->assertSessionHasErrors('user');

    $this->actingAs($admin)
        ->delete("/admin/users/{$created->id}")
        ->assertRedirect(route('admin.users.index'));

    expect(User::query()->find($created->id))->toBeNull()
        ->and(ActivityLog::query()->where('action', 'user.created')->exists())->toBeTrue()
        ->and(ActivityLog::query()->where('action', 'user.deleted')->exists())->toBeTrue();
});

test('admin can update library settings and weekly operating hours', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put('/admin/settings', [
            'due_date_mode' => 'hari_kerja',
            'renew_base' => 'jatuh_tempo_lama',
            'max_unpaid_fine' => 15000,
            'reservation_hold_days' => 3,
            'visit_dedupe_minutes' => 30,
            'late_strike_limit' => 4,
            'late_strike_window_days' => 60,
            'suspend_days' => 14,
            'recalc_due_on_holiday' => '1',
            'notification_channel' => 'whatsapp',
        ])
        ->assertRedirect(route('admin.settings.edit'));

    expect(LibrarySetting::getValue('due_date_mode'))->toBe('hari_kerja')
        ->and(LibrarySetting::getValue('max_unpaid_fine'))->toBe('15000');

    $hoursPayload = [];
    foreach (range(0, 6) as $day) {
        $isClosed = $day === 0 || $day === 6;
        $hoursPayload[] = [
            'weekday' => $day,
            'is_closed' => $isClosed ? '1' : '0',
            'open_time' => $isClosed ? null : '08:00',
            'close_time' => $isClosed ? null : '16:00',
        ];
    }

    $this->actingAs($admin)
        ->put('/admin/hours', ['hours' => $hoursPayload])
        ->assertRedirect(route('admin.hours.edit'));

    expect(LibraryHour::query()->find(0)?->is_closed)->toBeTrue()
        ->and(LibraryHour::query()->find(6)?->is_closed)->toBeTrue()
        ->and(LibraryHour::query()->find(1)?->is_closed)->toBeFalse()
        ->and(LibrarySetting::getValue('closed_weekdays'))->toBe('0,6')
        ->and(ActivityLog::query()->where('action', 'settings.updated')->exists())->toBeTrue()
        ->and(ActivityLog::query()->where('action', 'library_hours.updated')->exists())->toBeTrue();
});

test('database seeder populates settings, operating hours, and staff accounts idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(LibrarySetting::query()->count())->toBe(count(config('library.defaults')))
        ->and(LibraryHour::query()->count())->toBe(7)
        ->and(User::query()->where('email', 'admin@alpenliby.test')->first()?->role)->toBe(Role::Admin)
        ->and(User::query()->where('email', 'petugas@alpenliby.test')->first()?->role)->toBe(Role::Petugas);
});
