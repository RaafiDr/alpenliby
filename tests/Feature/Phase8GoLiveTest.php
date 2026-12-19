<?php

use App\Enums\Role;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Holiday;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\NationalHolidaySeeder;
use Database\Seeders\SampleLibraryDataSeeder;
use Illuminate\Support\Facades\Config;

test('national holiday and sample library seeders populate 120 books and 30 members idempotently', function (): void {
    $this->seed(NationalHolidaySeeder::class);
    $this->seed(NationalHolidaySeeder::class);

    expect(Holiday::query()->whereYear('date', now()->year)->count())->toBe(5);

    $this->seed(SampleLibraryDataSeeder::class);

    expect(Book::query()->count())->toBe(120)
        ->and(BookCopy::query()->count())->toBeGreaterThanOrEqual(240)
        ->and(Member::query()->count())->toBe(30)
        ->and(User::query()->where('email', 'anggota@alpenliby.test')->first()?->member)->not->toBeNull();
});

test('simulate-week command runs a full circulation cycle and blocks unforced production runs', function (): void {
    $this->artisan('library:simulate-week')
        ->assertSuccessful();

    expect(Loan::query()->count())->toBeGreaterThanOrEqual(1)
        ->and(Reservation::query()->count())->toBeGreaterThanOrEqual(1)
        ->and(Visit::query()->count())->toBeGreaterThanOrEqual(1);

    app()['env'] = 'production';
    $this->artisan('library:simulate-week')->assertFailed();
    app()['env'] = 'testing';
});

test('preflight check passes when baseline is seeded and enforces strict production flags', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->artisan('library:preflight')->assertSuccessful();

    Config::set('app.env', 'local');
    Config::set('app.debug', true);
    Config::set('app.url', 'http://localhost:8000');

    $this->artisan('library:preflight', ['--production' => true])->assertFailed();
});

test('readiness admin page is restricted to admin role', function (): void {
    $this->seed(DatabaseSeeder::class);

    $admin = User::factory()->admin()->create();
    $petugas = User::factory()->petugas()->create();
    $anggota = User::factory()->create(['role' => Role::Anggota]);

    $this->actingAs($admin)->get('/admin/readiness')->assertOk()->assertSee('Checklist Kesiapan Sistem');
    $this->actingAs($petugas)->get('/admin/readiness')->assertForbidden();
    $this->actingAs($anggota)->get('/admin/readiness')->assertForbidden();
});
