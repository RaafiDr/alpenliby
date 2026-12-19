<?php

use App\Enums\CopyStatus;
use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\ImportType;
use App\Enums\MovementType;
use App\Enums\ReservationStatus;
use App\Enums\ReturnStatus;
use App\Enums\Role;
use App\Enums\SanctionStatus;
use App\Enums\SanctionType;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\ImportLog;
use App\Models\Member;
use App\Models\MemberSanction;
use App\Models\MemberType;
use App\Models\PurchaseRequest;
use App\Models\Reservation;
use App\Models\Shelf;
use App\Models\User;
use App\Models\Visit;
use App\Services\LoanService;
use App\Services\MovementLogger;
use App\Services\ReportService;
use App\Services\ReturnService;

test('all 13 managerial reports render and export to PDF and Excel', function (): void {
    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 10, 'loan_days' => 7]);
    $member = Member::factory()->create([
        'member_type_id' => $type->id,
        'is_group' => true,
        'contact_person' => 'Wali Kelas',
        'class_name' => 'XI-IPA',
    ]);

    $shelfA = Shelf::factory()->create(['code' => 'R-A1']);
    $shelfB = Shelf::factory()->create(['code' => 'R-B2']);
    $book = Book::factory()->create(['title' => 'Fisika Dasar']);
    $copy1 = BookCopy::factory()->create(['book_id' => $book->id, 'shelf_id' => $shelfA->id]);
    $copy2 = BookCopy::factory()->create(['book_id' => $book->id, 'shelf_id' => $shelfA->id]);

    $loan = app(LoanService::class)->borrow($member, [$copy1->id], $staff);
    $item = $loan->items->firstOrFail();
    $item->update(['due_date' => today()->subDays(2)->toDateString(), 'adjust_note' => 'Libur mendadak']);

    app(ReturnService::class)->returnItem($item, $staff, ReturnStatus::Kembali, today(), payNow: true);
    Fine::query()->create([
        'loan_item_id' => $item->id,
        'member_id' => $member->id,
        'amount' => 4000,
        'reason' => FineReason::Terlambat,
        'status' => FineStatus::BelumBayar,
    ]);

    app(MovementLogger::class)->record($copy2, MovementType::PindahRak, $staff, $shelfB);
    Visit::query()->create(['member_id' => $member->id, 'visited_at' => now()]);
    MemberSanction::query()->create([
        'member_id' => $member->id,
        'type' => SanctionType::Peringatan,
        'reason' => 'Terlambat 1x',
        'start_date' => today(),
        'status' => SanctionStatus::Aktif,
    ]);
    PurchaseRequest::query()->create(['member_id' => $member->id, 'title' => 'Kimia Modern', 'requested_at' => now()]);
    ImportLog::query()->create([
        'type' => ImportType::Buku,
        'file_name' => 'buku.xlsx',
        'total_rows' => 5,
        'success_rows' => 5,
        'failed_rows' => 0,
        'user_id' => $staff->id,
        'created_at' => now(),
    ]);

    $catalog = app(ReportService::class)->catalog();
    expect($catalog)->toHaveCount(13);

    foreach (array_keys($catalog) as $reportKey) {
        $this->actingAs($staff)
            ->get("/admin/reports?type={$reportKey}")
            ->assertOk()
            ->assertSee($catalog[$reportKey]['title']);
    }

    foreach (['peminjaman', 'keterlambatan-denda', 'pergerakan-buku'] as $exportKey) {
        $pdfResponse = $this->actingAs($staff)->get("/admin/reports/{$exportKey}/pdf");
        $pdfResponse->assertOk();
        expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');

        $excelResponse = $this->actingAs($staff)->get("/admin/reports/{$exportKey}/excel");
        $excelResponse->assertOk();

        unset($pdfResponse, $excelResponse);
        gc_collect_cycles();
    }
});

test('portal member can view dashboard, catalog, digital card, renew own loan, reserve, cancel, and suggest books', function (): void {
    $staff = User::factory()->petugas()->create();
    $user = User::factory()->create(['role' => Role::Anggota]);
    $type = MemberType::factory()->create(['max_loans' => 5, 'loan_days' => 7, 'max_renewals' => 2]);
    $member = Member::factory()->create([
        'user_id' => $user->id,
        'member_type_id' => $type->id,
        'member_code' => 'AG-2026-00501',
    ]);

    $borrowedBook = Book::factory()->create(['title' => 'Buku Pinjaman Saya']);
    $borrowedCopy = BookCopy::factory()->create(['book_id' => $borrowedBook->id]);
    $loan = app(LoanService::class)->borrow($member, [$borrowedCopy->id], $staff, today()->subDays(3));
    $loanItem = $loan->items->firstOrFail();
    $initialDue = $loanItem->due_date->copy();

    $unavailableBook = Book::factory()->create(['title' => 'Buku Antrean']);
    BookCopy::factory()->create(['book_id' => $unavailableBook->id, 'status' => CopyStatus::Dipinjam]);

    $this->actingAs($user)->get('/portal')->assertOk()->assertSee('Buku Pinjaman Saya');
    $this->actingAs($user)->get('/portal/catalog')->assertOk()->assertSee('Buku Antrean');
    $this->actingAs($user)->get('/portal/loans')->assertOk()->assertSee($borrowedCopy->barcode);
    $this->actingAs($user)->get('/portal/card')->assertOk()->assertSee('AG-2026-00501');

    // Self-renew
    $this->actingAs($user)
        ->post("/portal/loans/{$loanItem->id}/renew")
        ->assertRedirect();

    expect($loanItem->fresh()->renew_count)->toBe(1)
        ->and($loanItem->fresh()->due_date->isAfter($initialDue))->toBeTrue();

    // Reserve & cancel
    $this->actingAs($user)
        ->post("/portal/books/{$unavailableBook->id}/reserve")
        ->assertRedirect(route('portal.reservations'));

    $reservation = Reservation::query()->where('member_id', $member->id)->firstOrFail();
    expect($reservation->status)->toBe(ReservationStatus::Antre);

    $this->actingAs($user)
        ->post("/portal/reservations/{$reservation->id}/cancel")
        ->assertRedirect();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Dibatalkan);

    // Purchase request with duplicate warning
    $this->actingAs($user)
        ->post('/portal/purchase-requests', [
            'title' => 'Buku Antrean',
            'author' => 'Penulis',
            'reason' => 'Butuh tambahan eksemplar',
        ])
        ->assertRedirect(route('portal.purchase-requests'))
        ->assertSessionHas('warning');

    expect(PurchaseRequest::query()->where('member_id', $member->id)->where('title', 'Buku Antrean')->exists())->toBeTrue();
});

test('portal enforces ownership policies and unlinked member accounts render safely', function (): void {
    $staff = User::factory()->petugas()->create();
    $unlinkedUser = User::factory()->create(['role' => Role::Anggota]);
    $userA = User::factory()->create(['role' => Role::Anggota]);
    $userB = User::factory()->create(['role' => Role::Anggota]);

    $memberA = Member::factory()->create(['user_id' => $userA->id]);
    $memberB = Member::factory()->create(['user_id' => $userB->id]);

    $copy = BookCopy::factory()->create();
    $loanB = app(LoanService::class)->borrow($memberB, [$copy->id], $staff);
    $loanItemB = $loanB->items->firstOrFail();

    $book = Book::factory()->create();
    $reservationB = Reservation::query()->create([
        'member_id' => $memberB->id,
        'book_id' => $book->id,
        'reserved_at' => now(),
        'status' => ReservationStatus::Antre,
    ]);

    // Unlinked user gets safe informational message instead of error
    $this->actingAs($unlinkedUser)->get('/portal')->assertOk();
    $this->actingAs($unlinkedUser)->get('/portal/loans')->assertOk();
    $this->actingAs($unlinkedUser)->get('/portal/card')->assertOk();
    $this->actingAs($unlinkedUser)->get('/portal/purchase-requests')->assertOk();

    // Member A cannot renew Member B's loan or cancel Member B's reservation, nor open admin reports
    $this->actingAs($userA)->post("/portal/loans/{$loanItemB->id}/renew")->assertForbidden();
    $this->actingAs($userA)->post("/portal/reservations/{$reservationB->id}/cancel")->assertForbidden();
    $this->actingAs($userA)->get('/admin/reports')->assertForbidden();
});
