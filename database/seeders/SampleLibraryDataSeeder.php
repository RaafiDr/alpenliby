<?php

namespace Database\Seeders;

use App\Enums\MemberStatus;
use App\Enums\MovementType;
use App\Enums\Role;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\Shelf;
use App\Models\User;
use App\Services\CodeGenerator;
use App\Services\MovementLogger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SampleLibraryDataSeeder extends Seeder
{
    /**
     * Seed 120 sample books with copies and 30 sample members for scale and parallel testing.
     */
    public function run(): void
    {
        $this->call([
            LibrarySettingSeeder::class,
            LibraryHourSeeder::class,
            UserSeeder::class,
            MemberTypeSeeder::class,
            CategorySeeder::class,
            ShelfSeeder::class,
            NationalHolidaySeeder::class,
        ]);

        $actor = User::query()->where('email', 'admin@alpenliby.test')->firstOrFail();
        $codeGenerator = app(CodeGenerator::class);
        $movementLogger = app(MovementLogger::class);

        $categories = Category::query()->where('is_reference', false)->get();
        $shelves = Shelf::query()->where('is_active', true)->get();
        $memberTypes = MemberType::query()->get();

        $portalUser = User::query()->firstOrCreate(
            ['email' => 'anggota@alpenliby.test'],
            [
                'name' => 'Anggota Contoh',
                'password' => Hash::make('password'),
                'role' => Role::Anggota,
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        $targetBooks = 120;
        $existingBooks = Book::query()->count();

        for ($i = $existingBooks + 1; $i <= $targetBooks; $i++) {
            $category = $categories[($i - 1) % max(1, $categories->count())];
            $shelf = $shelves[($i - 1) % max(1, $shelves->count())];

            $book = Book::query()->create([
                'isbn' => '97860200'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'title' => "Koleksi Perpustakaan #{$i} - ".fake()->words(3, true),
                'author' => fake()->name(),
                'publisher' => fake()->company(),
                'year' => fake()->numberBetween(2015, 2026),
                'category_id' => $category?->id,
                'call_number' => fake()->numerify('00#.#').' / '.strtoupper(fake()->lexify('???')),
                'price' => fake()->randomElement([55000, 75000, 95000, 120000]),
            ]);

            $copyTotal = ($i % 3 === 0) ? 3 : 2;
            for ($c = 0; $c < $copyTotal; $c++) {
                $copy = BookCopy::query()->create([
                    'book_id' => $book->id,
                    'barcode' => $codeGenerator->generateCopyBarcode($book),
                    'qr_token' => $codeGenerator->generateQrToken(),
                    'shelf_id' => $shelf?->id,
                ]);

                $movementLogger->record($copy, MovementType::Masuk, $actor, $shelf, note: 'Impor data uji awal.');
            }
        }

        if (! Member::query()->where('user_id', $portalUser->id)->exists()) {
            $defaultType = $memberTypes->first();
            Member::query()->create([
                'user_id' => $portalUser->id,
                'member_code' => $codeGenerator->generateMemberCode(),
                'qr_token' => $codeGenerator->generateQrToken(),
                'member_type_id' => $defaultType->id,
                'name' => $portalUser->name,
                'email' => $portalUser->email,
                'joined_at' => today()->toDateString(),
                'expired_at' => today()->addMonths($defaultType->membership_months)->toDateString(),
                'status' => MemberStatus::Aktif,
            ]);
        }

        $targetMembers = 30;
        $existingMembers = Member::query()->count();

        for ($m = $existingMembers + 1; $m <= $targetMembers; $m++) {
            $type = $memberTypes[($m - 1) % max(1, $memberTypes->count())];
            $isGroup = $m > ($targetMembers - 2);

            Member::query()->create([
                'member_code' => $codeGenerator->generateMemberCode(),
                'qr_token' => $codeGenerator->generateQrToken(),
                'member_type_id' => $type->id,
                'name' => $isGroup ? "Kelas Uji {$m}" : fake()->name(),
                'id_number' => fake()->numerify('3201##########'),
                'email' => "anggota{$m}@alpenliby.test",
                'phone' => fake()->numerify('0812########'),
                'joined_at' => today()->subDays(fake()->numberBetween(1, 30))->toDateString(),
                'expired_at' => today()->addMonths($type->membership_months)->toDateString(),
                'status' => MemberStatus::Aktif,
                'is_group' => $isGroup,
                'contact_person' => $isGroup ? 'Wali Kelas' : null,
                'class_name' => fake()->randomElement(['X-A', 'XI-IPA', 'XII-IPS']),
                'academic_year' => '2026/2027',
            ]);
        }
    }
}
