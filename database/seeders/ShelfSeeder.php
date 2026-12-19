<?php

namespace Database\Seeders;

use App\Models\Shelf;
use Illuminate\Database\Seeder;

class ShelfSeeder extends Seeder
{
    /**
     * Seed sample physical shelves.
     */
    public function run(): void
    {
        $shelves = [
            ['code' => 'R-A1', 'name' => 'Rak Umum & Fiksi A1', 'room' => 'Lantai 1', 'is_active' => true],
            ['code' => 'R-B1', 'name' => 'Rak Sains & Teknologi B1', 'room' => 'Lantai 1', 'is_active' => true],
            ['code' => 'R-REF', 'name' => 'Rak Referensi', 'room' => 'Lantai 1', 'is_active' => true],
        ];

        foreach ($shelves as $shelf) {
            Shelf::query()->firstOrCreate(
                ['code' => $shelf['code']],
                $shelf,
            );
        }
    }
}
