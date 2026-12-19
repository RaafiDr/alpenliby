<?php

namespace Database\Seeders;

use App\Models\MemberType;
use Illuminate\Database\Seeder;

class MemberTypeSeeder extends Seeder
{
    /**
     * Seed default member types and borrowing quotas.
     */
    public function run(): void
    {
        $types = [
            [
                'name' => 'Siswa',
                'max_loans' => 3,
                'loan_days' => 7,
                'max_renewals' => 1,
                'fine_per_day' => 1000,
                'membership_months' => 12,
            ],
            [
                'name' => 'Guru/Dosen',
                'max_loans' => 5,
                'loan_days' => 14,
                'max_renewals' => 2,
                'fine_per_day' => 1000,
                'membership_months' => 12,
            ],
            [
                'name' => 'Umum',
                'max_loans' => 2,
                'loan_days' => 7,
                'max_renewals' => 1,
                'fine_per_day' => 2000,
                'membership_months' => 12,
            ],
        ];

        foreach ($types as $type) {
            MemberType::query()->firstOrCreate(
                ['name' => $type['name']],
                $type,
            );
        }
    }
}
