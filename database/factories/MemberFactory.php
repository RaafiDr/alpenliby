<?php

namespace Database\Factories;

use App\Enums\MemberStatus;
use App\Models\Member;
use App\Models\MemberType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_code' => 'AG-'.now()->year.'-'.strtoupper(Str::random(6)),
            'qr_token' => Str::random(32),
            'member_type_id' => MemberType::factory(),
            'name' => fake()->name(),
            'id_number' => fake()->numerify('##########'),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'address' => fake()->address(),
            'joined_at' => today()->toDateString(),
            'expired_at' => today()->addYear()->toDateString(),
            'status' => MemberStatus::Aktif,
            'is_group' => false,
        ];
    }
}
