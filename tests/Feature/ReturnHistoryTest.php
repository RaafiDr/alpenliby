<?php

use App\Enums\ReturnStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\Shelf;
use App\Models\User;
use App\Services\LoanService;

test('returned books appear in return desk history and returned loan filter', function (): void {
    $staff = User::factory()->petugas()->create();
    $memberType = MemberType::factory()->create(['max_loans' => 5, 'loan_days' => 7]);
    $member = Member::factory()->create(['member_type_id' => $memberType->id, 'name' => 'Budi Santoso']);
    $category = Category::factory()->create();
    $shelf = Shelf::factory()->create();

    $returnedBook = Book::factory()->create(['title' => 'Algoritma Pemrograman', 'category_id' => $category->id]);
    $returnedCopy = BookCopy::factory()->create(['book_id' => $returnedBook->id, 'shelf_id' => $shelf->id, 'barcode' => 'BK-RET-001']);

    $activeBook = Book::factory()->create(['title' => 'Basis Data Modern', 'category_id' => $category->id]);
    $activeCopy = BookCopy::factory()->create(['book_id' => $activeBook->id, 'shelf_id' => $shelf->id, 'barcode' => 'BK-ACT-002']);

    $loanService = app(LoanService::class);
    $loan1 = $loanService->borrow($member, [$returnedCopy->id], $staff);
    $loanService->borrow($member, [$activeCopy->id], $staff);

    $loanItemToReturn = $loan1->items()->firstOrFail();

    $this->actingAs($staff)
        ->post(route('admin.returns.store'), [
            'loan_item_id' => $loanItemToReturn->id,
            'return_status' => ReturnStatus::Kembali->value,
        ])
        ->assertRedirect(route('admin.returns.create'));

    $this->actingAs($staff)
        ->get(route('admin.returns.create'))
        ->assertOk()
        ->assertSee('Riwayat Pengembalian Terbaru')
        ->assertSee('Algoritma Pemrograman')
        ->assertSee('BK-RET-001')
        ->assertSee('Budi Santoso')
        ->assertDontSee('Basis Data Modern');

    $this->actingAs($staff)
        ->get(route('admin.loans.index', ['filter' => 'returned']))
        ->assertOk()
        ->assertSee('Algoritma Pemrograman')
        ->assertDontSee('Basis Data Modern');
});
