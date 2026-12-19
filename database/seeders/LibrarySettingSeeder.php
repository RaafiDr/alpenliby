<?php

namespace Database\Seeders;

use App\Models\LibrarySetting;
use Illuminate\Database\Seeder;

class LibrarySettingSeeder extends Seeder
{
    /**
     * Seed the default library settings from config.
     */
    public function run(): void
    {
        /** @var array<string, string> $defaults */
        $defaults = config('library.defaults', []);

        foreach ($defaults as $key => $value) {
            LibrarySetting::query()->firstOrCreate(
                ['key_name' => $key],
                ['value' => (string) $value],
            );
        }
    }
}
