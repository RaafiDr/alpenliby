<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'isbn' => fake()->isbn13(),
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'publisher' => fake()->company(),
            'year' => (int) fake()->year(),
            'category_id' => Category::factory(),
            'call_number' => fake()->numerify('###.#').' / '.strtoupper(fake()->lexify('???')),
            'price' => 75000,
            'description' => fake()->paragraph(),
        ];
    }
}
