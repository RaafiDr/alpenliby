<?php

use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\FineStatus;
use App\Enums\MemberStatus;
use App\Enums\MovementType;
use App\Enums\ReservationStatus;
use App\Enums\ReturnStatus;
use App\Enums\SanctionStatus;
use App\Enums\SanctionType;
use App\Mail\MemberNotificationMail;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Holiday;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Models\MemberSanction;
use App\Models\MemberType;
use App\Models\Reservation;
use App\Models\User;
use App\Services\DueDateCalculator;
use App\Services\HolidayService;
use App\Services\LoanService;
use App\Services\RenewalService;
use App\Services\ReservationService;
use App\Services\ReturnService;
use App\Services\SanctionService;
use Illuminate\Support\Facades\Mail;

test('case 5: an active reservation by another member blocks renewal', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 5, 'loan_days' => 7, 'max_renewals' => 2]);
    $book = Book::factory()->create();
    $copyA = BookCopy::factory()->create(['book_id' => $book->id]);
    $copyB = BookCopy::factory()->create(['book_id' => $book->id]);

    $borrower = Member::factory()->create(['member_type_id' => $type->id]);
    $otherBorrower = Member::factory()->create(['member_type_id' => $type->id]);
    $queueMember = Member::factory()->create(['member_type_id' => $type->id]);

    $loan = app(LoanService::class)->borrow($borrower, [$copyA->id], $staff);
    app(LoanService::class)->borrow($otherBorrower, [$copyB->id], $staff);

    $reservation = app(ReservationService::class)->reserve($queueMember, $book, $staff);
    expect($reservation->status)->toBe(ReservationStatus::Antre);

    $item = $loan->items->firstOrFail();

    expect(fn () => app(RenewalService::class)->renew($item, $staff))
        ->toThrow(DomainException::class);

    expect($item->fresh()->renew_count)->toBe(0)
        ->and($item->fresh()->due_date->toDateString())->toBe($item->due_date->toDateString());
});

test('renewal extends the due date based on the renewal date and increments the counter', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 7, 'max_renewals' => 2]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);
    $copy = BookCopy::factory()->create();

    $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff);
    $item = $loan->items->firstOrFail();

    $expectedDueDate = app(DueDateCalculator::class)->calculate(today(), 7);

    $renewed = app(RenewalService::class)->renew($item, $staff);

    expect($renewed->renew_count)->toBe(1)
        ->and($renewed->due_date->toDateString())->toBe($expectedDueDate->toDateString())
        ->and($renewed->adjust_note)->toContain('Diperpanjang');

    expect(ActivityLog::query()->where('action', 'loan.renewed')->exists())->toBeTrue();
});

test('renewal is rejected once the member type renewal limit is reached', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 7, 'max_renewals' => 1]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);
    $copy = BookCopy::factory()->create();

    $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff);
    $item = $loan->items->firstOrFail();

    app(RenewalService::class)->renew($item, $staff);

    expect(fn () => app(RenewalService::class)->renew($item->fresh(), $staff))
        ->toThrow(DomainException::class);

    expect($item->fresh()->renew_count)->toBe(1);
});

test('case 14a: a single late return raises a warning and notifies the member', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    LibrarySetting::setValue('late_strike_limit', '3');
    LibrarySetting::setValue('late_strike_window_days', '90');

    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 2, 'fine_per_day' => 1000]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);
    $copy = BookCopy::factory()->create();

    $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff, today()->subDays(12));
    $item = $loan->items->firstOrFail();

    app(ReturnService::class)->returnItem($item, $staff, ReturnStatus::Kembali, today()->subDays(5));

    $result = app(SanctionService::class)->runDaily(today());

    expect($result['warnings'])->toBe(1)
        ->and($result['suspensions'])->toBe(0);

    $member->refresh();

    expect($member->status)->toBe(MemberStatus::Aktif)
        ->and($member->suspended_until)->toBeNull();

    $sanction = MemberSanction::query()->where('member_id', $member->id)->firstOrFail();

    expect($sanction->type)->toBe(SanctionType::Peringatan)
        ->and($sanction->status)->toBe(SanctionStatus::Aktif);

    Mail::assertSent(
        MemberNotificationMail::class,
        fn (MemberNotificationMail $mail): bool => $mail->title === 'Peringatan Keterlambatan',
    );
});

test('case 14: three late returns in the window suspend the member for seven days', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    LibrarySetting::setValue('max_unpaid_fine', '1000000');
    LibrarySetting::setValue('late_strike_limit', '3');
    LibrarySetting::setValue('late_strike_window_days', '90');
    LibrarySetting::setValue('suspend_days', '7');

    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 5, 'loan_days' => 2, 'fine_per_day' => 1000]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);

    // An on-time loan that stays active while the member is suspended.
    $activeCopy = BookCopy::factory()->create();
    $activeLoan = app(LoanService::class)->borrow($member, [$activeCopy->id], $staff);
    $activeItem = $activeLoan->items->firstOrFail();

    for ($i = 1; $i <= 3; $i++) {
        $copy = BookCopy::factory()->create();
        $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff, today()->subDays(12));
        $item = $loan->items->firstOrFail();

        app(ReturnService::class)->returnItem($item, $staff, ReturnStatus::Kembali, today()->subDays(5));
    }

    expect(app(SanctionService::class)->countLateStrikes($member, today()))->toBe(3);

    $result = app(SanctionService::class)->runDaily(today());

    expect($result['suspensions'])->toBe(1);

    $member->refresh();

    expect($member->status)->toBe(MemberStatus::Suspend)
        ->and($member->suspended_until?->toDateString())->toBe(today()->addDays(7)->toDateString());

    $sanction = MemberSanction::query()
        ->where('member_id', $member->id)
        ->where('type', SanctionType::Suspend->value)
        ->firstOrFail();

    expect($sanction->status)->toBe(SanctionStatus::Aktif);

    Mail::assertSent(
        MemberNotificationMail::class,
        fn (MemberNotificationMail $mail): bool => $mail->title === 'Sanksi Suspend',
    );

    // Borrowing is blocked while suspended.
    $blockedCopy = BookCopy::factory()->create();
    expect(fn () => app(LoanService::class)->borrow($member->fresh(), [$blockedCopy->id], $staff))
        ->toThrow(DomainException::class);

    // Returning and paying fines must still work during suspension.
    $returned = app(ReturnService::class)->returnItem($activeItem->fresh(), $staff);

    expect($returned['loan_item']->return_status)->toBe(ReturnStatus::Kembali)
        ->and($returned['fine'])->toBeNull();

    $fine = Fine::query()->where('member_id', $member->id)->firstOrFail();
    $paid = app(ReturnService::class)->payFine($fine, $staff);

    expect($paid->status)->toBe(FineStatus::Lunas);
});

test('case 15: the daily job lifts a suspension after the suspend window passes', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 7]);
    $member = Member::factory()->create([
        'member_type_id' => $type->id,
        'status' => MemberStatus::Suspend,
        'suspended_until' => today()->subDay()->toDateString(),
    ]);

    $sanction = MemberSanction::factory()->suspend()->create([
        'member_id' => $member->id,
        'start_date' => today()->subDays(7)->toDateString(),
        'end_date' => today()->subDay()->toDateString(),
    ]);

    $this->artisan('library:run-sanctions')->assertSuccessful();

    $member->refresh();
    $sanction->refresh();

    expect($member->status)->toBe(MemberStatus::Aktif)
        ->and($member->suspended_until)->toBeNull()
        ->and($sanction->status)->toBe(SanctionStatus::Berakhir);

    // The reactivated member may borrow again.
    $copy = BookCopy::factory()->create();
    $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff);

    expect($loan->items)->toHaveCount(1);
});

test('strikes already punished by an ended suspension do not immediately re-suspend the member', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    LibrarySetting::setValue('max_unpaid_fine', '1000000');
    LibrarySetting::setValue('late_strike_limit', '3');
    LibrarySetting::setValue('late_strike_window_days', '90');
    LibrarySetting::setValue('suspend_days', '7');

    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 5, 'loan_days' => 2, 'fine_per_day' => 1000]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);

    for ($i = 1; $i <= 3; $i++) {
        $copy = BookCopy::factory()->create();
        $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff, today()->subDays(20));
        $item = $loan->items->firstOrFail();

        app(ReturnService::class)->returnItem($item, $staff, ReturnStatus::Kembali, today()->subDays(12));
    }

    MemberSanction::factory()->suspend()->create([
        'member_id' => $member->id,
        'start_date' => today()->subDays(8)->toDateString(),
        'end_date' => today()->subDay()->toDateString(),
    ]);

    $member->update([
        'status' => MemberStatus::Suspend,
        'suspended_until' => today()->subDay()->toDateString(),
    ]);

    $this->artisan('library:run-sanctions')->assertSuccessful();

    $member->refresh();

    expect($member->status)->toBe(MemberStatus::Aktif)
        ->and($member->suspended_until)->toBeNull()
        ->and(
            MemberSanction::query()
                ->where('member_id', $member->id)
                ->where('type', SanctionType::Suspend->value)
                ->where('status', SanctionStatus::Aktif->value)
                ->count(),
        )->toBe(0);
});

test('case 16: adding a holiday shifts affected active due dates and keeps the original', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $admin = User::factory()->admin()->create();
    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 7]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);
    $copy = BookCopy::factory()->create();

    $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff);
    $item = $loan->items->firstOrFail();

    $holidayDate = today()->addDays(5);
    $item->update([
        'due_date' => $holidayDate->toDateString(),
        'due_date_original' => $holidayDate->toDateString(),
    ]);

    $this->actingAs($admin)
        ->postJson('/admin/holidays/preview', ['date' => $holidayDate->toDateString()])
        ->assertOk()
        ->assertJsonPath('count', 1);

    $this->actingAs($admin)
        ->post('/admin/holidays', [
            'date' => $holidayDate->toDateString(),
            'name' => 'Libur Uji',
            'type' => 'nasional',
        ])
        ->assertRedirect();

    $expectedDueDate = app(DueDateCalculator::class)->shiftToOpenDay($holidayDate);

    $item->refresh();

    expect($item->due_date->toDateString())->toBe($expectedDueDate->toDateString())
        ->and($item->due_date_original->toDateString())->toBe($holidayDate->toDateString())
        ->and($item->adjust_note)->toContain('Libur Uji');

    expect(
        ActivityLog::query()
            ->where('action', 'loan.due_date_adjusted')
            ->where('detail', 'like', '%'.$copy->barcode.'%')
            ->exists(),
    )->toBeTrue();

    Mail::assertSent(
        MemberNotificationMail::class,
        fn (MemberNotificationMail $mail): bool => $mail->title === 'Jatuh Tempo Disesuaikan',
    );
});

test('case 17: adding a holiday does not shift loans that are already overdue', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $admin = User::factory()->admin()->create();
    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 7]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);
    $copy = BookCopy::factory()->create();

    $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff, today()->subDays(10));
    $item = $loan->items->firstOrFail();

    $overdueDate = today()->subDays(3);
    $item->update([
        'due_date' => $overdueDate->toDateString(),
        'due_date_original' => $overdueDate->toDateString(),
    ]);

    $this->actingAs($admin)
        ->postJson('/admin/holidays/preview', ['date' => $overdueDate->toDateString()])
        ->assertOk()
        ->assertJsonPath('count', 0);

    $this->actingAs($admin)
        ->post('/admin/holidays', [
            'date' => $overdueDate->toDateString(),
            'name' => 'Libur Retroaktif',
            'type' => 'perpustakaan',
        ])
        ->assertRedirect();

    $item->refresh();

    expect($item->due_date->toDateString())->toBe($overdueDate->toDateString())
        ->and($item->adjust_note)->toBeNull();

    expect(Holiday::query()->whereDate('date', $overdueDate->toDateString())->exists())->toBeTrue();
});

test('returning a copy with an active queue holds it for the first member in FIFO order', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 7]);
    $book = Book::factory()->create();
    $copy = BookCopy::factory()->create(['book_id' => $book->id]);

    $borrower = Member::factory()->create(['member_type_id' => $type->id]);
    $first = Member::factory()->create(['member_type_id' => $type->id]);
    $second = Member::factory()->create(['member_type_id' => $type->id]);

    $loan = app(LoanService::class)->borrow($borrower, [$copy->id], $staff);
    $item = $loan->items->firstOrFail();

    $firstReservation = app(ReservationService::class)->reserve($first, $book, $staff);
    $secondReservation = app(ReservationService::class)->reserve($second, $book, $staff);

    $result = app(ReturnService::class)->returnItem($item, $staff, ReturnStatus::Kembali);

    expect($result['reservation']?->id)->toBe($firstReservation->id);

    $copy->refresh();
    $firstReservation->refresh();

    expect($copy->status)->toBe(CopyStatus::Ditahan)
        ->and($copy->location)->toBe(CopyLocation::Ditahan)
        ->and($firstReservation->status)->toBe(ReservationStatus::SiapDiambil)
        ->and($firstReservation->hold_until)->not->toBeNull();

    expect(
        $copy->movements()
            ->where('movement_type', MovementType::TahanReservasi->value)
            ->exists(),
    )->toBeTrue();

    // The copy is locked for the reserving member; others cannot borrow it.
    expect(fn () => app(LoanService::class)->borrow($second, [$copy->id], $staff))
        ->toThrow(DomainException::class);

    Mail::assertSent(
        MemberNotificationMail::class,
        fn (MemberNotificationMail $mail): bool => $mail->title === 'Reservasi Siap Diambil',
    );

    // The reserving member picks it up; the reservation completes.
    $pickupLoan = app(ReservationService::class)->pickup($firstReservation->fresh(), $staff);

    expect($pickupLoan->member_id)->toBe($first->id)
        ->and($copy->fresh()->status)->toBe(CopyStatus::Dipinjam)
        ->and($firstReservation->fresh()->status)->toBe(ReservationStatus::Selesai)
        ->and($secondReservation->fresh()->status)->toBe(ReservationStatus::Antre);
});

test('expired holds are released to the next reservation in the queue', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 7]);
    $book = Book::factory()->create();
    $copy = BookCopy::factory()->create(['book_id' => $book->id]);

    $borrower = Member::factory()->create(['member_type_id' => $type->id]);
    $first = Member::factory()->create(['member_type_id' => $type->id]);
    $second = Member::factory()->create(['member_type_id' => $type->id]);

    $loan = app(LoanService::class)->borrow($borrower, [$copy->id], $staff);
    $item = $loan->items->firstOrFail();

    $firstReservation = app(ReservationService::class)->reserve($first, $book, $staff);
    $secondReservation = app(ReservationService::class)->reserve($second, $book, $staff);

    app(ReturnService::class)->returnItem($item, $staff, ReturnStatus::Kembali);

    expect($firstReservation->fresh()->status)->toBe(ReservationStatus::SiapDiambil);

    $expired = app(ReservationService::class)->expireStaleHolds($staff, today()->addDays(3));

    expect($expired)->toBe(1)
        ->and($firstReservation->fresh()->status)->toBe(ReservationStatus::Hangus)
        ->and($secondReservation->fresh()->status)->toBe(ReservationStatus::SiapDiambil)
        ->and($copy->fresh()->status)->toBe(CopyStatus::Ditahan);
});

test('expiring a hold with no remaining queue returns the copy to the shelf', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 7]);
    $book = Book::factory()->create();
    $copy = BookCopy::factory()->create(['book_id' => $book->id]);

    $borrower = Member::factory()->create(['member_type_id' => $type->id]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);

    $loan = app(LoanService::class)->borrow($borrower, [$copy->id], $staff);
    $item = $loan->items->firstOrFail();

    $reservation = app(ReservationService::class)->reserve($member, $book, $staff);

    app(ReturnService::class)->returnItem($item, $staff, ReturnStatus::Kembali);

    expect($copy->fresh()->status)->toBe(CopyStatus::Ditahan);

    $expired = app(ReservationService::class)->expireStaleHolds($staff, today()->addDays(3));

    expect($expired)->toBe(1)
        ->and($reservation->fresh()->status)->toBe(ReservationStatus::Hangus)
        ->and($copy->fresh()->status)->toBe(CopyStatus::Tersedia);
});

test('the reservation desk rejects a title while an available copy still exists', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $staff = User::factory()->petugas()->create();
    $member = Member::factory()->create();
    $book = Book::factory()->create();
    BookCopy::factory()->create(['book_id' => $book->id]);

    expect(fn () => app(ReservationService::class)->reserve($member, $book, $staff))
        ->toThrow(DomainException::class);

    expect(Reservation::query()->count())->toBe(0);
});

test('the phase 5 screens render sanctions and reservations for staff', function (): void {
    Mail::fake();
    app(HolidayService::class)->clearCache();

    $admin = User::factory()->admin()->create();
    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 7]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);
    $copy = BookCopy::factory()->create();

    $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff);

    MemberSanction::factory()->create([
        'member_id' => $member->id,
        'reason' => 'Peringatan uji tampilan',
    ]);

    Reservation::factory()->create([
        'member_id' => $member->id,
    ]);

    $this->actingAs($staff)->get("/admin/members/{$member->id}")->assertOk()
        ->assertSee('Peringatan uji tampilan');
    $this->actingAs($staff)->get("/admin/loans/{$loan->id}")->assertOk()
        ->assertSee('Peringatan uji tampilan');
    $this->actingAs($staff)->get('/admin/returns/create?code='.$copy->barcode)->assertOk()
        ->assertSee('Peringatan uji tampilan');

    $this->actingAs($staff)->get('/admin/reservations')->assertOk()
        ->assertSee('Antrean Reservasi');
    $this->actingAs($staff)->get('/admin/sanctions')->assertOk()
        ->assertSee('Sanksi Anggota');
    $this->actingAs($admin)->get('/admin/holidays')->assertOk()
        ->assertSee('Kalender Hari Libur');
});
