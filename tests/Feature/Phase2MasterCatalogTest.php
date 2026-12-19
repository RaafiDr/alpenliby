<?php

use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\MemberStatus;
use App\Enums\MovementType;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BookMovement;
use App\Models\Category;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\Shelf;
use App\Models\User;

test('staff can register a member with auto-generated code and print CR80 PDF card', function (): void {
    $staff = User::factory()->petugas()->create();
    $memberType = MemberType::factory()->create(['name' => 'Umum']);

    $this->actingAs($staff)
        ->post('/admin/members', [
            'member_type_id' => $memberType->id,
            'name' => 'Budi Santoso',
            'id_number' => '3201010101010001',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'joined_at' => '2026-12-09',
            'expired_at' => '2027-12-09',
            'status' => MemberStatus::Aktif->value,
        ])
        ->assertRedirect();

    $member = Member::query()->where('name', 'Budi Santoso')->first();

    expect($member)->not->toBeNull()
        ->and($member->member_code)->toStartWith('AG-')
        ->and(strlen($member->qr_token))->toBe(32);

    $pdfResponse = $this->actingAs($staff)->get("/admin/members/{$member->id}/card-pdf");
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');
});

test('staff can create a book with initial copies, record shelf move, and print 50x25mm labels', function (): void {
    $staff = User::factory()->petugas()->create();
    $category = Category::factory()->create(['name' => 'Sains']);
    $shelfA = Shelf::factory()->create(['code' => 'R-A1']);
    $shelfB = Shelf::factory()->create(['code' => 'R-B2']);

    $this->actingAs($staff)
        ->post('/admin/books', [
            'title' => 'Algoritma Praktis',
            'author' => 'Dewi Lestari',
            'isbn' => '9786020000011',
            'category_id' => $category->id,
            'call_number' => '005.1 / ALG',
            'price' => 95000,
            'initial_copies' => 2,
            'shelf_id' => $shelfA->id,
        ])
        ->assertRedirect();

    $book = Book::query()->where('title', 'Algoritma Praktis')->firstOrFail();
    expect($book->copies()->count())->toBe(2);

    $copy = $book->copies()->firstOrFail();
    expect($copy->movements()->count())->toBe(1)
        ->and($copy->movements()->first()?->movement_type)->toBe(MovementType::Masuk)
        ->and($copy->location)->toBe(CopyLocation::DiRak);

    $this->actingAs($staff)
        ->post("/admin/copies/{$copy->id}/move", [
            'movement_type' => MovementType::PindahRak->value,
            'to_shelf_id' => $shelfB->id,
            'note' => 'Dipindahkan ke rak baru',
        ])
        ->assertRedirect();

    $copy->refresh();
    expect($copy->shelf_id)->toBe($shelfB->id)
        ->and($copy->movements()->count())->toBe(2);

    $labelResponse = $this->actingAs($staff)->get("/admin/copies/{$copy->id}/label-pdf");
    $labelResponse->assertOk();
    expect($labelResponse->headers->get('content-type'))->toContain('application/pdf');
    expect($copy->fresh()->label_printed_at)->not->toBeNull();
});

test('book movements are strictly append-only and block updates or deletes', function (): void {
    $staff = User::factory()->petugas()->create();
    $copy = BookCopy::factory()->create();

    $movement = BookMovement::query()->create([
        'copy_id' => $copy->id,
        'moved_at' => now(),
        'movement_type' => MovementType::Masuk,
        'user_id' => $staff->id,
    ]);

    expect(fn () => $movement->update(['note' => 'diubah']))->toThrow(LogicException::class);
    expect(fn () => $movement->delete())->toThrow(LogicException::class);
});

test('case 9: scanning barcode and QR of the same copy resolves to the same copy', function (): void {
    $staff = User::factory()->petugas()->create();
    $copy = BookCopy::factory()->create([
        'barcode' => 'BK-000010-01',
        'qr_token' => 'tokencopy1234567890',
    ]);

    $byBarcode = $this->actingAs($staff)
        ->getJson('/admin/api/lookup?code=BK-000010-01')
        ->assertOk()
        ->json('data.id');

    $byQrToken = $this->actingAs($staff)
        ->getJson('/admin/api/lookup?code=tokencopy1234567890')
        ->assertOk()
        ->json('data.id');

    $byQrUrl = $this->actingAs($staff)
        ->getJson('/admin/api/lookup?code='.urlencode('https://perpus.test/c/tokencopy1234567890'))
        ->assertOk()
        ->json('data.id');

    expect($byBarcode)->toBe($copy->id)
        ->and($byQrToken)->toBe($copy->id)
        ->and($byQrUrl)->toBe($copy->id);
});

test('case 10: unauthenticated member QR scan hides private member data while staff sees full details', function (): void {
    $member = Member::factory()->create([
        'name' => 'Rahasia Pribadi',
        'email' => 'rahasia@example.com',
        'phone' => '081999888777',
        'id_number' => '9988776655',
        'qr_token' => 'membertoken12345',
    ]);

    $this->get('/m/membertoken12345')
        ->assertOk()
        ->assertSee($member->member_code)
        ->assertDontSee('Rahasia Pribadi')
        ->assertDontSee('rahasia@example.com')
        ->assertDontSee('081999888777')
        ->assertDontSee('9988776655');

    $staff = User::factory()->petugas()->create();

    $this->actingAs($staff)
        ->get('/m/membertoken12345')
        ->assertOk()
        ->assertSee('Rahasia Pribadi')
        ->assertSee('rahasia@example.com');
});

test('case 11: soft-deleted or removed copy is rejected by lookup and public QR route', function (): void {
    $staff = User::factory()->petugas()->create();
    $copy = BookCopy::factory()->create([
        'barcode' => 'BK-000099-01',
        'qr_token' => 'deletedcopytoken99',
        'status' => CopyStatus::Tersedia,
    ]);

    $this->actingAs($staff)
        ->delete("/admin/copies/{$copy->id}")
        ->assertRedirect();

    $this->actingAs($staff)
        ->getJson('/admin/api/lookup?code=BK-000099-01')
        ->assertNotFound();

    $this->actingAs($staff)
        ->getJson('/admin/api/lookup?code=deletedcopytoken99')
        ->assertNotFound();

    $this->get('/c/deletedcopytoken99')->assertNotFound();
});

test('case 23: soft-deleted books and members are excluded from active search results', function (): void {
    $staff = User::factory()->petugas()->create();
    $book = Book::factory()->create(['title' => 'Buku Terhapus Rahasia']);
    $member = Member::factory()->create(['name' => 'Anggota Terhapus']);

    $book->delete();
    $member->delete();

    $this->actingAs($staff)
        ->get('/admin/books?search=Buku+Terhapus+Rahasia')
        ->assertOk()
        ->assertViewHas('books', fn ($books): bool => $books->isEmpty())
        ->assertSee('Belum ada buku di katalog.');

    $this->get('/?q=Buku+Terhapus+Rahasia')
        ->assertOk()
        ->assertViewHas('books', fn ($books): bool => $books->isEmpty())
        ->assertSee('Belum ada buku yang cocok dengan pencarian Anda.');

    $this->actingAs($staff)
        ->get('/admin/members?search=Anggota+Terhapus')
        ->assertOk()
        ->assertViewHas('members', fn ($members): bool => $members->isEmpty())
        ->assertSee('Belum ada data anggota.');
});
