<?php

namespace Database\Factories;

use App\Models\MemberType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberType>
 */
class MemberTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'max_loans' => 3,
            'loan_days' => 7,
            'max_renewals' => 1,
            'fine_per_day' => 1000,
            'membership_months' => 12,
        ];
    }
}
