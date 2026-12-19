<?php

namespace Database\Seeders;

use App\Models\LibraryHour;
use Illuminate\Database\Seeder;

class LibraryHourSeeder extends Seeder
{
    /**
     * Seed the default weekly operating hours (Monday-Saturday open, Sunday closed).
     */
    public function run(): void
    {
        $schedule = [
            0 => ['is_closed' => true, 'open_time' => null, 'close_time' => null],
            1 => ['is_closed' => false, 'open_time' => '08:00:00', 'close_time' => '16:00:00'],
            2 => ['is_closed' => false, 'open_time' => '08:00:00', 'close_time' => '16:00:00'],
            3 => ['is_closed' => false, 'open_time' => '08:00:00', 'close_time' => '16:00:00'],
            4 => ['is_closed' => false, 'open_time' => '08:00:00', 'close_time' => '16:00:00'],
            5 => ['is_closed' => false, 'open_time' => '08:00:00', 'close_time' => '16:00:00'],
            6 => ['is_closed' => false, 'open_time' => '08:00:00', 'close_time' => '13:00:00'],
        ];

        foreach ($schedule as $weekday => $hours) {
            LibraryHour::query()->firstOrCreate(
                ['weekday' => $weekday],
                $hours,
            );
        }
    }
}
