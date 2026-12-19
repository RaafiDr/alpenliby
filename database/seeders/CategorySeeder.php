<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed sample book categories including a reference-only category.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Fiksi', 'is_reference' => false],
            ['name' => 'Sains & Teknologi', 'is_reference' => false],
            ['name' => 'Sejarah & Sosial', 'is_reference' => false],
            ['name' => 'Referensi', 'is_reference' => true],
        ];

        foreach ($categories as $category) {
            Category::query()->firstOrCreate(
                ['name' => $category['name']],
                $category,
            );
        }
    }
}
