<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('member_types', function (Blueprint $table): void {
            $table->string('code_prefix', 10)->default('AG')->after('name');
        });

        $existing = DB::table('member_types')->get();

        foreach ($existing as $row) {
            $lower = mb_strtolower((string) $row->name);
            $prefix = match (true) {
                str_contains($lower, 'siswa') || str_contains($lower, 'pelajar') => 'SW',
                str_contains($lower, 'guru') || str_contains($lower, 'pendidik') => 'GR',
                str_contains($lower, 'karyawan') || str_contains($lower, 'pegawai') || str_contains($lower, 'staf') => 'KR',
                default => 'AG',
            };

            DB::table('member_types')
                ->where('id', $row->id)
                ->update(['code_prefix' => $prefix]);
        }

        $defaults = [
            [
                'match' => 'siswa',
                'name' => 'Siswa',
                'code_prefix' => 'SW',
                'max_loans' => 3,
                'loan_days' => 7,
                'max_renewals' => 1,
                'fine_per_day' => 500,
                'membership_months' => 12,
            ],
            [
                'match' => 'guru',
                'name' => 'Guru',
                'code_prefix' => 'GR',
                'max_loans' => 5,
                'loan_days' => 14,
                'max_renewals' => 2,
                'fine_per_day' => 500,
                'membership_months' => 12,
            ],
            [
                'match' => 'karyawan',
                'name' => 'Karyawan',
                'code_prefix' => 'KR',
                'max_loans' => 5,
                'loan_days' => 14,
                'max_renewals' => 2,
                'fine_per_day' => 500,
                'membership_months' => 12,
            ],
        ];

        foreach ($defaults as $item) {
            $exists = DB::table('member_types')
                ->whereRaw('LOWER(name) LIKE ?', ["%{$item['match']}%"])
                ->exists();

            if (! $exists) {
                DB::table('member_types')->insert([
                    'name' => $item['name'],
                    'code_prefix' => $item['code_prefix'],
                    'max_loans' => $item['max_loans'],
                    'loan_days' => $item['loan_days'],
                    'max_renewals' => $item['max_renewals'],
                    'fine_per_day' => $item['fine_per_day'],
                    'membership_months' => $item['membership_months'],
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('member_types', function (Blueprint $table): void {
            $table->dropColumn('code_prefix');
        });
    }
};
