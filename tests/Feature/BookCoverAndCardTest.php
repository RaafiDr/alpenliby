<?php

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\Book;
use App\Models\Category;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('staff can upload replace and remove book cover and serve it on public catalog', function (): void {
    Storage::fake('public');

    $staff = User::factory()->petugas()->create();
    $category = Category::factory()->create();
    $cover = UploadedFile::fake()->image('cover.jpg', 300, 420);

    $response = $this->actingAs($staff)->post(route('admin.books.store'), [
        'title' => 'Laskar Pelangi',
        'author' => 'Andrea Hirata',
        'category_id' => $category->id,
        'initial_copies' => 1,
        'cover' => $cover,
    ]);

    $book = Book::query()->where('title', 'Laskar Pelangi')->firstOrFail();
    $response->assertRedirect(route('admin.books.show', $book));

    expect($book->cover_url)->not->toBeNull();
    Storage::disk('public')->assertExists($book->cover_url);
    expect($book->coverDisplayUrl())->toContain(route('books.cover', $book, false));

    $this->get(route('books.cover', $book))
        ->assertOk();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('books.cover', $book, false));

    $oldCover = $book->cover_url;
    $newCover = UploadedFile::fake()->image('cover-baru.png', 320, 440);

    $this->actingAs($staff)
        ->put(route('admin.books.update', $book), [
            'title' => 'Laskar Pelangi Edisi Baru',
            'category_id' => $category->id,
            'cover' => $newCover,
        ])
        ->assertRedirect(route('admin.books.show', $book));

    $book->refresh();
    expect($book->cover_url)->not->toBe($oldCover);
    Storage::disk('public')->assertMissing($oldCover);
    Storage::disk('public')->assertExists($book->cover_url);

    $currentCover = $book->cover_url;
    $this->actingAs($staff)
        ->put(route('admin.books.update', $book), [
            'title' => 'Laskar Pelangi Edisi Baru',
            'category_id' => $category->id,
            'remove_cover' => '1',
        ])
        ->assertRedirect(route('admin.books.show', $book));

    $book->refresh();
    expect($book->cover_url)->toBeNull();
    Storage::disk('public')->assertMissing($currentCover);
    $this->get(route('books.cover', $book))->assertNotFound();
});

test('cr80 member card pdf renders with and without member photo', function (): void {
    Storage::fake('public');

    $staff = User::factory()->petugas()->create();
    $memberType = MemberType::factory()->create(['name' => 'Siswa']);

    $memberWithoutPhoto = Member::factory()->create([
        'member_type_id' => $memberType->id,
        'status' => MemberStatus::Aktif,
    ]);

    $pdfNoPhoto = $this->actingAs($staff)->get(route('admin.members.card-pdf', $memberWithoutPhoto));
    $pdfNoPhoto->assertOk();
    expect($pdfNoPhoto->headers->get('content-type'))->toContain('application/pdf');
    expect(preg_match_all('/\/Type\s*\/Page\b(?!s)/', (string) $pdfNoPhoto->getContent()))->toBe(2);

    $photoPath = UploadedFile::fake()->image('foto.jpg', 180, 220)->store('members', 'public');
    $memberWithPhoto = Member::factory()->create([
        'member_type_id' => $memberType->id,
        'status' => MemberStatus::Aktif,
        'photo_url' => $photoPath,
    ]);

    $pdfWithPhoto = $this->actingAs($staff)->get(route('admin.members.card-pdf', $memberWithPhoto));
    $pdfWithPhoto->assertOk();
    expect($pdfWithPhoto->headers->get('content-type'))->toContain('application/pdf');
    expect(preg_match_all('/\/Type\s*\/Page\b(?!s)/', (string) $pdfWithPhoto->getContent()))->toBe(2);
});

test('public and portal catalogs support new arrivals sorting and badge', function (): void {
    $category = Category::factory()->create();
    $anggota = User::factory()->create(['role' => Role::Anggota]);

    $olderBook = Book::factory()->create([
        'title' => 'Alpha Koleksi Lama',
        'category_id' => $category->id,
        'created_at' => now()->subDays(45),
    ]);

    $newestBook = Book::factory()->create([
        'title' => 'Zebra Buku Baru',
        'category_id' => $category->id,
        'created_at' => now()->subDay(),
    ]);

    expect($olderBook->isNewArrival())->toBeFalse();
    expect($newestBook->isNewArrival())->toBeTrue();

    $publicResponse = $this->get(route('home', ['sort' => 'terbaru']));
    $publicResponse->assertOk()
        ->assertSee('Buku Baru (New Arrivals)')
        ->assertSeeInOrder(['Zebra Buku Baru', 'Alpha Koleksi Lama']);

    $portalResponse = $this->actingAs($anggota)->get(route('portal.catalog', ['sort' => 'terbaru']));
    $portalResponse->assertOk()
        ->assertSeeInOrder(['Zebra Buku Baru', 'Alpha Koleksi Lama']);
});
