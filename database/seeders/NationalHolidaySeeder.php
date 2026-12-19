<?php

namespace Database\Seeders;

use App\Enums\HolidaySource;
use App\Enums\HolidayType;
use App\Models\Holiday;
use App\Services\HolidayService;
use Illuminate\Database\Seeder;

class NationalHolidaySeeder extends Seeder
{
    /**
     * Seed baseline national holidays for the current year idempotently.
     */
    public function run(): void
    {
        $year = now()->year;

        $holidays = [
            ["{$year}-01-01", 'Tahun Baru Masehi', HolidayType::Nasional],
            ["{$year}-05-01", 'Hari Buruh Internasional', HolidayType::Nasional],
            ["{$year}-06-01", 'Hari Lahir Pancasila', HolidayType::Nasional],
            ["{$year}-08-17", 'Hari Kemerdekaan Republik Indonesia', HolidayType::Nasional],
            ["{$year}-12-25", 'Hari Raya Natal', HolidayType::Nasional],
        ];

        foreach ($holidays as [$date, $name, $type]) {
            if (! Holiday::query()->whereDate('date', $date)->exists()) {
                Holiday::query()->create([
                    'date' => $date,
                    'name' => $name,
                    'type' => $type,
                    'source' => HolidaySource::Impor,
                ]);
            }
        }

        app(HolidayService::class)->clearCache($year);
    }
}
