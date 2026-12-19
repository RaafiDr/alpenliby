<?php

use App\Enums\HolidaySource;
use App\Enums\HolidayType;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Holiday;
use App\Models\LibraryHour;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\User;
use App\Services\DueDateCalculator;
use App\Services\FineCalculator;
use App\Services\HolidayService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function seedDefaultHours(array $closedWeekdays = [0]): void
{
    foreach (range(0, 6) as $day) {
        $isClosed = in_array($day, $closedWeekdays, true);
        LibraryHour::query()->updateOrCreate(
            ['weekday' => $day],
            [
                'is_closed' => $isClosed,
                'open_time' => $isClosed ? null : '08:00:00',
                'close_time' => $isClosed ? null : '16:00:00',
            ],
        );
    }
    app(HolidayService::class)->clearCache();
}

test('case 1: due date landing on Sunday shifts to Monday in Mode A', function (): void {
    seedDefaultHours([0]);
    $calculator = app(DueDateCalculator::class);

    // 2026-12-06 is Sunday; +7 days from 2026-11-29 (Sunday) = 2026-12-06 (Sunday) -> shifts to 2026-12-07 (Monday)
    $start = Carbon::parse('2026-11-29');
    $due = $calculator->calculate($start, 7, 'geser');

    expect($due->toDateString())->toBe('2026-12-07');
});

test('case 2: due date landing on consecutive holidays shifts to first open day', function (): void {
    seedDefaultHours([0]);

    // 2026-12-07 (Mon) & 2026-12-08 (Tue) are holidays; 2026-12-06 is Sunday
    Holiday::query()->create(['date' => '2026-12-07', 'name' => 'Libur 1', 'type' => HolidayType::Nasional, 'source' => HolidaySource::Manual]);
    Holiday::query()->create(['date' => '2026-12-08', 'name' => 'Libur 2', 'type' => HolidayType::CutiBersama, 'source' => HolidaySource::Manual]);
    app(HolidayService::class)->clearCache(2026);

    $calculator = app(DueDateCalculator::class);
    $due = $calculator->calculate(Carbon::parse('2026-11-29'), 7, 'geser');

    expect($due->toDateString())->toBe('2026-12-09');
});

test('mode B counts only open working days', function (): void {
    seedDefaultHours([0]);
    Holiday::query()->create(['date' => '2026-12-09', 'name' => 'Libur Tengah Pekan', 'type' => HolidayType::Nasional, 'source' => HolidaySource::Manual]);
    app(HolidayService::class)->clearCache(2026);

    $calculator = app(DueDateCalculator::class);
    // Start Mon 2026-12-07, 3 working days: Tue 8 (1), Wed 9 skipped (holiday), Thu 10 (2), Fri 11 (3)
    $due = $calculator->calculate(Carbon::parse('2026-12-07'), 3, 'hari_kerja');

    expect($due->toDateString())->toBe('2026-12-11');
});

test('case 3 and 7: fine calculation excludes closed days and holidays and charges zero on due date', function (): void {
    seedDefaultHours([0]);
    Holiday::query()->create(['date' => '2026-12-14', 'name' => 'Libur Senin', 'type' => HolidayType::Nasional, 'source' => HolidaySource::Manual]);
    app(HolidayService::class)->clearCache(2026);

    $staff = User::factory()->petugas()->create();
    $memberType = MemberType::factory()->create(['fine_per_day' => 1000]);
    $member = Member::factory()->create(['member_type_id' => $memberType->id]);
    $book = Book::factory()->create(['price' => 100000]);
    $copy = BookCopy::factory()->create(['book_id' => $book->id]);

    $loan = Loan::query()->create([
        'member_id' => $member->id,
        'user_id' => $staff->id,
        'loan_date' => '2026-12-05',
    ]);

    // Due Saturday 2026-12-12
    $item = LoanItem::query()->create([
        'loan_id' => $loan->id,
        'copy_id' => $copy->id,
        'due_date' => '2026-12-12',
        'due_date_original' => '2026-12-12',
    ]);

    $fineCalc = app(FineCalculator::class);

    // Case 7: returned on due date -> 0 fine
    $onTime = $fineCalc->calculateLateFine($item, Carbon::parse('2026-12-12'));
    expect($onTime['late_days'])->toBe(0)
        ->and($onTime['amount'])->toBe(0.0);

    // Case 3: returned Wed 2026-12-16 -> Sun 13 (closed), Mon 14 (holiday), Tue 15 (open=1), Wed 16 (open=2)
    $late = $fineCalc->calculateLateFine($item, Carbon::parse('2026-12-16'));
    expect($late['late_days'])->toBe(2)
        ->and($late['amount'])->toBe(2000.0);
});

test('case 24: custom closed weekdays in library_hours such as Friday are respected', function (): void {
    // Close Friday (5) and Sunday (0)
    seedDefaultHours([0, 5]);
    $calculator = app(DueDateCalculator::class);

    // 2026-12-04 + 7 = 2026-12-11 (Friday, closed) -> shifts to Saturday 2026-12-12
    $due = $calculator->calculate(Carbon::parse('2026-12-04'), 7, 'geser');

    expect($due->toDateString())->toBe('2026-12-12');
});
