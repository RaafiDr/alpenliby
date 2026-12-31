<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $studentTypeIds = DB::table('member_types')
            ->where(function ($query): void {
                $query->where('code_prefix', 'SW')
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%siswa%'])
                    ->orWhereRaw('LOWER(name) LIKE ?', ['%pelajar%']);
            })
            ->pluck('id')
            ->all();

        if ($studentTypeIds === []) {
            return;
        }

        DB::transaction(function () use ($studentTypeIds): void {
            $students = DB::table('members')
                ->whereIn('member_type_id', $studentTypeIds)
                ->where('member_code', 'like', 'AG-%')
                ->orderBy('id')
                ->get(['id', 'member_code', 'joined_at']);

            if ($students->isEmpty()) {
                return;
            }

            /** @var array<int, int> $nextByYear */
            $nextByYear = [];

            foreach ($students as $student) {
                $year = now()->year;

                if (preg_match('/^AG-(\d{4})-/', (string) $student->member_code, $matches) === 1) {
                    $year = (int) $matches[1];
                } elseif (! empty($student->joined_at)) {
                    $year = (int) substr((string) $student->joined_at, 0, 4);
                }

                $prefix = "SW-{$year}-";

                if (! isset($nextByYear[$year])) {
                    $latest = DB::table('members')
                        ->where('member_code', 'like', "{$prefix}%")
                        ->orderByDesc('member_code')
                        ->value('member_code');

                    $nextNumber = 1;
                    if ($latest !== null) {
                        $suffix = substr((string) $latest, strlen($prefix));
                        if (ctype_digit($suffix)) {
                            $nextNumber = ((int) $suffix) + 1;
                        }
                    }

                    $nextByYear[$year] = $nextNumber;
                }

                do {
                    $candidate = $prefix.str_pad((string) $nextByYear[$year], 5, '0', STR_PAD_LEFT);
                    $exists = DB::table('members')->where('member_code', $candidate)->exists();
                    $nextByYear[$year]++;
                } while ($exists);

                DB::table('members')
                    ->where('id', $student->id)
                    ->update(['member_code' => $candidate]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // One-way member code normalization; existing relations reference member_id.
    }
};
