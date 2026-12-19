<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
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
        ]);
    }
}
