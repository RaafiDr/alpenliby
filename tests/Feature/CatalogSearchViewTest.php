<?php

use App\Enums\CopyStatus;
use App\Enums\Role;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\User;

test('public catalog search renders opac result layout with metadata and highlighted keywords', function (): void {
    $category = Category::factory()->create(['name' => 'Monograf teks volume']);
    $book = Book::factory()->create([
        'title' => 'Karena 1950 mdpl',
        'author' => 'Alno Aliftyo',
        'publisher' => 'Jejak Publisher',
        'year' => 2020,
        'call_number' => '899.221 3 ALN k',
        'isbn' => '9786230001112',
        'category_id' => $category->id,
    ]);

    BookCopy::factory()->create([
        'book_id' => $book->id,
        'status' => CopyStatus::Tersedia->value,
    ]);
    BookCopy::factory()->create([
        'book_id' => $book->id,
        'status' => CopyStatus::Dipinjam->value,
    ]);

    $response = $this->get(route('home', ['q' => 'mdpl']));

    $response->assertOk()
        ->assertSee('Pencarian Sederhana')
        ->assertSee('Pilih semua')
        ->assertSee('Tambah ke tampung')
        ->assertSee('Menampilkan 1 - 1 dari 1 hasil')
        ->assertSee('Jenis Buku')
        ->assertSee('Monograf teks volume')
        ->assertSee('Kreator')
        ->assertSee('Alno Aliftyo')
        ->assertSee('Penerbitan')
        ->assertSee('Jejak Publisher, 2020')
        ->assertSee('No. Panggil')
        ->assertSee('899.221 3 ALN k')
        ->assertDontSee('ISBN 9786230001112')
        ->assertSee('Konten Digital')
        ->assertSee('Tidak Tersedia')
        ->assertSee('Ketersediaan')
        ->assertSee('1 dari 2 Item')
        ->assertSee('<mark class="bg-[#ffff00] text-slate-900 px-0.5 rounded-[1px]">mdpl</mark>', false);
});

test('catalog search highlighting safely escapes html in title and query', function (): void {
    $category = Category::factory()->create();
    Book::factory()->create([
        'title' => 'Panduan <script>alert(1)</script> Laravel',
        'author' => 'Penulis Aman',
        'category_id' => $category->id,
    ]);

    $response = $this->get(route('home', ['q' => 'Laravel']));

    $response->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertSee('<mark class="bg-[#ffff00] text-slate-900 px-0.5 rounded-[1px]">Laravel</mark>', false);
});

test('portal catalog search renders opac result layout and keeps reservation action', function (): void {
    $memberType = MemberType::factory()->create();
    $user = User::factory()->create(['role' => Role::Anggota]);
    Member::factory()->create([
        'user_id' => $user->id,
        'member_type_id' => $memberType->id,
    ]);

    $category = Category::factory()->create(['name' => 'Fiksi']);
    $book = Book::factory()->create([
        'title' => 'Langkah pasti 2891 MDPL',
        'author' => 'Khairul Munir',
        'category_id' => $category->id,
    ]);
    BookCopy::factory()->create([
        'book_id' => $book->id,
        'status' => CopyStatus::Dipinjam->value,
    ]);

    $response = $this->actingAs($user)->get(route('portal.catalog', ['q' => 'mdpl']));

    $response->assertOk()
        ->assertSee('Pencarian Sederhana')
        ->assertSee('0 dari 1 Item')
        ->assertSee('Reservasi')
        ->assertSee('<mark class="bg-[#ffff00] text-slate-900 px-0.5 rounded-[1px]">MDPL</mark>', false);
});
