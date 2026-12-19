<?php

namespace Database\Factories;

use App\Enums\SanctionStatus;
use App\Enums\SanctionType;
use App\Models\Member;
use App\Models\MemberSanction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberSanction>
 */
class MemberSanctionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'type' => SanctionType::Peringatan,
            'reason' => fake()->sentence(6),
            'start_date' => today()->toDateString(),
            'end_date' => null,
            'auto_generated' => true,
            'status' => SanctionStatus::Aktif,
            'created_by' => null,
            'created_at' => now(),
        ];
    }

    /**
     * Indicate that the sanction is a suspension.
     */
    public function suspend(): static
    {
        return $this->state(fn (): array => [
            'type' => SanctionType::Suspend,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
        ]);
    }
}
