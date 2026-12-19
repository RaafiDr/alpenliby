<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'is_reference' => false,
        ];
    }

    /**
     * Indicate that books in this category are reference-only.
     */
    public function reference(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_reference' => true,
        ]);
    }
}
