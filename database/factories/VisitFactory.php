<?php

namespace Database\Factories;

use App\Enums\VisitMethod;
use App\Enums\VisitPurpose;
use App\Models\Member;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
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
            'visitor_name' => null,
            'visited_at' => now(),
            'purpose' => VisitPurpose::Baca,
            'method' => VisitMethod::Qr,
            'recorded_by' => null,
        ];
    }

    /**
     * Indicate that the visit was made by a non-member guest.
     */
    public function guest(): static
    {
        return $this->state(fn (): array => [
            'member_id' => null,
            'visitor_name' => fake()->name(),
            'method' => VisitMethod::Manual,
        ]);
    }
}
