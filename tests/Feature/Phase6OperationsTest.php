<?php

use App\Enums\CopyLocation;
use App\Enums\FineReason;
use App\Enums\FineStatus;
use App\Enums\ImportType;
use App\Enums\MemberStatus;
use App\Enums\MovementType;
use App\Enums\PurchaseRequestStatus;
use App\Enums\ReturnStatus;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\ImportLog;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\PurchaseRequest;
use App\Models\Shelf;
use App\Models\User;
use App\Models\Visit;
use App\Services\ImportService;
use App\Services\LoanService;
use App\Services\ReturnService;
use PhpOffice\PhpSpreadsheet\IOFactory;

test('case 12: stocktake detects wrong-shelf and missing copies and applies movements', function (): void {
    $staff = User::factory()->petugas()->create();
    $shelfA = Shelf::factory()->create(['code' => 'R-A1']);
    $shelfB = Shelf::factory()->create(['code' => 'R-B1']);

    $matchedCopy = BookCopy::factory()->create(['shelf_id' => $shelfA->id, 'barcode' => 'BK-000001-01']);
    $missingCopy = BookCopy::factory()->create(['shelf_id' => $shelfA->id, 'barcode' => 'BK-000001-02']);
    $wrongShelfCopy = BookCopy::factory()->create(['shelf_id' => $shelfB->id, 'barcode' => 'BK-000001-03']);

    $this->actingAs($staff)
        ->followingRedirects()
        ->post('/admin/stocktake', [
            'shelf_id' => $shelfA->id,
            'codes' => [$matchedCopy->barcode, $wrongShelfCopy->barcode],
            'move_wrong_shelf' => '1',
            'mark_missing' => '1',
        ])
        ->assertOk()
        ->assertSee('1 dipindah rak, 1 ditandai hilang.')
        ->assertSee('BK-000001-02')
        ->assertSee('BK-000001-03');

    $wrongShelfCopy->refresh();
    $missingCopy->refresh();

    expect($wrongShelfCopy->shelf_id)->toBe($shelfA->id)
        ->and($wrongShelfCopy->movements()->first()?->movement_type)->toBe(MovementType::PindahRak)
        ->and($missingCopy->location)->toBe(CopyLocation::Hilang)
        ->and($missingCopy->movements()->first()?->movement_type)->toBe(MovementType::Hilang);
});

test('case 18: group loan borrows 30 copies in one transaction and supports partial return', function (): void {
    $staff = User::factory()->petugas()->create();
    $groupType = MemberType::factory()->create(['name' => 'Kelas', 'max_loans' => 40, 'loan_days' => 14]);
    $groupMember = Member::factory()->create([
        'member_type_id' => $groupType->id,
        'member_code' => 'AG-2026-00900',
        'name' => 'Kelas X-A',
        'is_group' => true,
        'contact_person' => 'Ibu Sari',
    ]);

    $copies = BookCopy::factory()->count(30)->create();

    $this->actingAs($staff)
        ->post('/admin/group-loans', [
            'member_code' => $groupMember->member_code,
            'copy_codes' => $copies->pluck('barcode')->all(),
        ])
        ->assertRedirect();

    expect($groupMember->activeLoanCount())->toBe(30);

    $returnedItems = LoanItem::query()
        ->whereIn('copy_id', $copies->take(10)->pluck('id'))
        ->get();

    $returnService = app(ReturnService::class);
    foreach ($returnedItems as $item) {
        $returnService->returnItem($item, $staff, ReturnStatus::Kembali);
    }

    expect($groupMember->activeLoanCount())->toBe(20);
});

test('case 19: scanning member visit twice within 30 minutes records only one row', function (): void {
    $staff = User::factory()->petugas()->create();
    $member = Member::factory()->create(['member_code' => 'AG-2026-00111', 'status' => MemberStatus::Suspend]);

    $this->actingAs($staff)
        ->post('/admin/visits', [
            'code' => $member->member_code,
            'purpose' => 'baca',
        ])
        ->assertRedirect(route('admin.visits.index'));

    $this->actingAs($staff)
        ->post('/admin/visits', [
            'code' => $member->member_code,
            'purpose' => 'baca',
        ])
        ->assertRedirect(route('admin.visits.index'));

    expect(Visit::query()->where('member_id', $member->id)->count())->toBe(1);
});

test('case 20: import validation saves valid rows, logs errors, and exports failed rows', function (): void {
    $staff = User::factory()->petugas()->create();
    $type = MemberType::factory()->create(['name' => 'Siswa']);

    $importService = app(ImportService::class);
    $validation = $importService->validate(ImportType::Anggota, [
        [
            'nama' => 'Ani Wijaya',
            'nis' => '262710099',
            'jenis_anggota' => 'Siswa',
            'email' => 'ani@example.com',
            'telepon' => '08123456',
            'alamat' => 'Jl. Mawar',
            'tanggal_daftar' => '2026-12-01',
            'tanggal_kadaluarsa' => '2027-12-01',
            'kelas' => 'X-1',
            'tahun_ajaran' => '2026/2027',
        ],
        [
            'nama' => '',
            'nis' => str_repeat('1', 31),
            'jenis_anggota' => 'Tidak Ada',
            'email' => 'invalid-email',
        ],
    ]);

    expect($validation['total'])->toBe(2)
        ->and($validation['valid'])->toBe(1)
        ->and($validation['failed'])->toBe(1);

    $log = $importService->commit(ImportType::Anggota, $validation, 'anggota.xlsx', $staff);

    expect($log)->toBeInstanceOf(ImportLog::class)
        ->and($log->success_rows)->toBe(1)
        ->and($log->failed_rows)->toBe(1)
        ->and(Member::query()->where('name', 'Ani Wijaya')->value('id_number'))->toBe('262710099');

    $templateResponse = $this->actingAs($staff)->get('/admin/imports/template/anggota');
    $templateResponse->assertOk();
    $spreadsheet = IOFactory::load($templateResponse->getFile()->getPathname());
    $headings = $spreadsheet->getActiveSheet()->toArray()[0] ?? [];
    expect($headings)->toContain('nis');

    $failedDownload = $this->actingAs($staff)->get("/admin/imports/{$log->id}/failed");
    $failedDownload->assertOk();
});

test('case 21: class promotion refuses to graduate members with active loans or unpaid fines and supports undo', function (): void {
    $staff = User::factory()->petugas()->create();
    $borrower = Member::factory()->create(['class_name' => 'XII-A', 'academic_year' => '2026/2027']);
    $finedMember = Member::factory()->create(['class_name' => 'XII-A', 'academic_year' => '2026/2027']);
    $clearMember = Member::factory()->create(['class_name' => 'XII-A', 'academic_year' => '2026/2027']);

    $copy = BookCopy::factory()->create();
    $loan = app(LoanService::class)->borrow($borrower, [$copy->id], $staff);

    $oldLoan = app(LoanService::class)->borrow($finedMember, [BookCopy::factory()->create()->id], $staff);
    app(ReturnService::class)->returnItem($oldLoan->items->firstOrFail(), $staff, ReturnStatus::Kembali);
    Fine::query()->create([
        'loan_item_id' => $oldLoan->items->firstOrFail()->id,
        'member_id' => $finedMember->id,
        'amount' => 5000,
        'reason' => FineReason::Terlambat,
        'status' => FineStatus::BelumBayar,
    ]);

    $this->actingAs($staff)
        ->post('/admin/promotions', [
            'action' => 'graduate',
            'member_ids' => [$borrower->id, $finedMember->id],
        ])
        ->assertSessionHasErrors('promotions');

    expect($borrower->fresh()->status)->toBe(MemberStatus::Aktif)
        ->and($finedMember->fresh()->status)->toBe(MemberStatus::Aktif);

    // Clear member can be promoted and undone while no new transactions exist
    $this->actingAs($staff)
        ->post('/admin/promotions', [
            'action' => 'promote',
            'member_ids' => [$clearMember->id],
            'class_name' => 'Alumni',
            'academic_year' => '2027/2028',
        ])
        ->assertRedirect(route('admin.promotions.index'));

    expect($clearMember->fresh()->class_name)->toBe('Alumni');

    $batchLog = ActivityLog::query()
        ->where('action', 'members.promoted')
        ->latest('id')
        ->firstOrFail();

    $this->actingAs($staff)
        ->post("/admin/promotions/{$batchLog->id}/undo")
        ->assertRedirect(route('admin.promotions.index'));

    expect($clearMember->fresh()->class_name)->toBe('XII-A');
});

test('case 22: purchase request flags catalog duplicates and transitions to purchased', function (): void {
    $staff = User::factory()->petugas()->create();
    $member = Member::factory()->create(['member_code' => 'AG-2026-00222']);
    $existingBook = Book::factory()->create([
        'title' => 'Laskar Pelangi',
        'isbn' => '978-979-3062-79-2',
    ]);

    $this->actingAs($staff)
        ->post('/admin/purchase-requests', [
            'member_code' => $member->member_code,
            'title' => 'Laskar Pelangi',
            'isbn' => '9789793062792',
            'reason' => 'Stok kurang',
        ])
        ->assertRedirect(route('admin.purchase-requests.index'))
        ->assertSessionHas('warning');

    $requestModel = PurchaseRequest::query()->where('title', 'Laskar Pelangi')->firstOrFail();

    $this->actingAs($staff)
        ->post("/admin/purchase-requests/{$requestModel->id}/transition", ['status' => PurchaseRequestStatus::Disetujui->value])
        ->assertRedirect();

    $this->actingAs($staff)
        ->post("/admin/purchase-requests/{$requestModel->id}/transition", [
            'status' => PurchaseRequestStatus::Dibeli->value,
            'book_id' => $existingBook->id,
        ])
        ->assertRedirect();

    expect($requestModel->fresh()->status)->toBe(PurchaseRequestStatus::Dibeli)
        ->and($requestModel->fresh()->book_id)->toBe($existingBook->id);
});
