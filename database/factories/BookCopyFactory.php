<?php

namespace Database\Factories;

use App\Enums\CopyCondition;
use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Shelf;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'barcode' => 'BK-'.strtoupper(Str::random(6)).'-01',
            'qr_token' => Str::random(32),
            'shelf_id' => Shelf::factory(),
            'location' => CopyLocation::DiRak,
            'condition_' => CopyCondition::Baik,
            'status' => CopyStatus::Tersedia,
        ];
    }
}
