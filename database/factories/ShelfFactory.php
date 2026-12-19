<?php

namespace Database\Factories;

use App\Models\Shelf;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shelf>
 */
class ShelfFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'R-'.strtoupper(Str::random(4)),
            'name' => 'Rak '.fake()->word(),
            'room' => 'Lantai 1',
            'is_active' => true,
        ];
    }
}
