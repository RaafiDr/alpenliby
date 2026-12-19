<?php

use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\MovementType;
use App\Enums\ReturnStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\Holiday;
use App\Models\LibrarySetting;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\User;
use App\Services\HolidayService;
use App\Services\LoanService;
use App\Services\ReturnService;
use Carbon\Carbon;

test('case 4: member at loan quota limit cannot borrow an additional copy', function (): void {
    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 2, 'loan_days' => 7]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);

    $copy1 = BookCopy::factory()->create();
    $copy2 = BookCopy::factory()->create();
    $copy3 = BookCopy::factory()->create();

    $loanService = app(LoanService::class);
    $loanService->borrow($member, [$copy1->id, $copy2->id], $staff);

    expect(fn () => $loanService->borrow($member, [$copy3->id], $staff))
        ->toThrow(DomainException::class);
});

test('case 6: member with unpaid fines exceeding limit cannot borrow', function (): void {
    LibrarySetting::setValue('max_unpaid_fine', '10000');
    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['max_loans' => 3, 'loan_days' => 7]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);
    $oldCopy = BookCopy::factory()->create();
    $newCopy = BookCopy::factory()->create();

    $loanService = app(LoanService::class);
    $loan = $loanService->borrow($member, [$oldCopy->id], $staff, Carbon::parse('2026-11-01'));
    $item = $loan->items->firstOrFail();

    Fine::query()->create([
        'loan_item_id' => $item->id,
        'member_id' => $member->id,
        'amount' => 15000,
        'reason' => FineReason::Terlambat,
        'status' => FineStatus::BelumBayar,
    ]);

    expect(fn () => $loanService->borrow($member, [$newCopy->id], $staff))
        ->toThrow(DomainException::class);
});

test('reference books cannot be borrowed', function (): void {
    $staff = User::factory()->petugas()->create();
    $member = Member::factory()->create();
    $refCategory = Category::factory()->reference()->create();
    $book = Book::factory()->create(['category_id' => $refCategory->id]);
    $copy = BookCopy::factory()->create(['book_id' => $book->id]);

    expect(fn () => app(LoanService::class)->borrow($member, [$copy->id], $staff))
        ->toThrow(DomainException::class);
});

test('case 8: lost book return charges book price plus admin fee and logs movement', function (): void {
    $staff = User::factory()->petugas()->create();
    $member = Member::factory()->create();
    $book = Book::factory()->create(['price' => 85000]);
    $copy = BookCopy::factory()->create(['book_id' => $book->id]);

    $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff, Carbon::parse('2026-12-01'));
    $item = $loan->items->firstOrFail();

    $result = app(ReturnService::class)->returnItem(
        $item,
        $staff,
        ReturnStatus::Hilang,
        Carbon::parse('2026-12-05'),
        damageOrAdminFee: 10000,
    );

    $fine = $result['fine'];
    $copy->refresh();

    expect($fine)->not->toBeNull()
        ->and((float) $fine->amount)->toBe(95000.0)
        ->and($fine->reason)->toBe(FineReason::Hilang)
        ->and($copy->status)->toBe(CopyStatus::Nonaktif)
        ->and($copy->location)->toBe(CopyLocation::Hilang)
        ->and($copy->movements()->first()?->movement_type)->toBe(MovementType::Hilang);
});

test('case 13: changing member type fine rate does not alter previously recorded fine snapshot', function (): void {
    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['fine_per_day' => 1000, 'loan_days' => 3]);
    $member = Member::factory()->create(['member_type_id' => $type->id]);
    $book = Book::factory()->create(['price' => 200000]);
    $copy = BookCopy::factory()->create(['book_id' => $book->id]);

    app(HolidayService::class)->clearCache();
    $loan = app(LoanService::class)->borrow($member, [$copy->id], $staff, Carbon::parse('2026-12-01'));
    $item = $loan->items->firstOrFail();

    // Due 2026-12-04 (Fri); return 2026-12-05 (Sat) -> 1 open day late = Rp1.000
    $result = app(ReturnService::class)->returnItem($item, $staff, ReturnStatus::Kembali, Carbon::parse('2026-12-05'));
    $fine = $result['fine'];

    expect($fine)->not->toBeNull()
        ->and((float) $fine->rate_applied)->toBe(1000.0)
        ->and((float) $fine->amount)->toBe(1000.0);

    // Rate changes later
    $type->update(['fine_per_day' => 5000]);

    $fine->refresh();
    expect((float) $fine->rate_applied)->toBe(1000.0)
        ->and((float) $fine->amount)->toBe(1000.0);
});

test('concurrency: borrowing the same copy twice succeeds only once', function (): void {
    $staff = User::factory()->petugas()->create();
    $memberA = Member::factory()->create();
    $memberB = Member::factory()->create();
    $copy = BookCopy::factory()->create();

    $loanService = app(LoanService::class);
    $loanA = $loanService->borrow($memberA, [$copy->id], $staff);

    expect($loanA->items)->toHaveCount(1)
        ->and($copy->fresh()->status)->toBe(CopyStatus::Dipinjam);

    expect(fn () => $loanService->borrow($memberB, [$copy->id], $staff))
        ->toThrow(DomainException::class);
});

test('staff can process borrow, print receipt PDF, return, and pay or waive fines via HTTP', function (): void {
    $staff = User::factory()->petugas()->create();
    $admin = User::factory()->admin()->create();
    $type = MemberType::factory()->create(['loan_days' => 5, 'fine_per_day' => 1000]);
    $member = Member::factory()->create(['member_type_id' => $type->id, 'member_code' => 'AG-2026-00777']);
    $book = Book::factory()->create(['price' => 120000]);
    $copy = BookCopy::factory()->create(['book_id' => $book->id, 'barcode' => 'BK-000777-01']);

    $this->actingAs($staff)
        ->post('/admin/loans', [
            'member_code' => 'AG-2026-00777',
            'copy_codes' => ['BK-000777-01'],
        ])
        ->assertRedirect();

    $loanItem = LoanItem::query()->where('copy_id', $copy->id)->firstOrFail();

    $pdf = $this->actingAs($staff)->get("/admin/loans/{$loanItem->loan_id}/receipt-pdf");
    $pdf->assertOk();
    expect($pdf->headers->get('content-type'))->toContain('application/pdf');

    // Backdate due date so returning today triggers a fine
    $loanItem->update(['due_date' => today()->subDays(3)->toDateString()]);

    $this->actingAs($staff)
        ->post('/admin/returns', [
            'loan_item_id' => $loanItem->id,
            'return_status' => ReturnStatus::Kembali->value,
        ])
        ->assertRedirect(route('admin.returns.create'));

    $fine = Fine::query()->where('loan_item_id', $loanItem->id)->firstOrFail();
    expect($fine->status)->toBe(FineStatus::BelumBayar);

    $this->actingAs($staff)
        ->post("/admin/fines/{$fine->id}/pay")
        ->assertRedirect();

    expect($fine->fresh()->status)->toBe(FineStatus::Lunas);

    // Waive fine flow
    $waivableFine = Fine::query()->create([
        'loan_item_id' => $loanItem->id,
        'member_id' => $member->id,
        'amount' => 2000,
        'reason' => FineReason::Rusak,
        'status' => FineStatus::BelumBayar,
    ]);

    $this->actingAs($staff)
        ->post("/admin/fines/{$waivableFine->id}/waive", ['reason' => 'Kebijakan kepala perpustakaan'])
        ->assertRedirect();

    expect($waivableFine->fresh()->status)->toBe(FineStatus::Dibebaskan)
        ->and($waivableFine->fresh()->note)->toBe('Kebijakan kepala perpustakaan');

    // Holidays management restricted to admin
    $this->actingAs($staff)->get('/admin/holidays')->assertForbidden();
    $this->actingAs($admin)
        ->post('/admin/holidays', [
            'date' => '2026-12-25',
            'name' => 'Hari Natal',
            'type' => 'nasional',
        ])
        ->assertRedirect();

    expect(
        Holiday::query()
            ->whereDate('date', '2026-12-25')
            ->where('name', 'Hari Natal')
            ->exists(),
    )->toBeTrue();
});
