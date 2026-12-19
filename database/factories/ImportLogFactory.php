<?php

namespace Database\Factories;

use App\Enums\ImportType;
use App\Models\ImportLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportLog>
 */
class ImportLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ImportType::Anggota,
            'file_name' => 'impor-anggota.xlsx',
            'total_rows' => 10,
            'success_rows' => 8,
            'failed_rows' => 2,
            'error_detail' => ['failed' => []],
            'user_id' => User::factory(),
            'created_at' => now(),
        ];
    }
}
