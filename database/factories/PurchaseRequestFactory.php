<?php

namespace Database\Factories;

use App\Enums\PurchaseRequestStatus;
use App\Models\Member;
use App\Models\PurchaseRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseRequest>
 */
class PurchaseRequestFactory extends Factory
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
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'publisher' => fake()->company(),
            'isbn' => fake()->unique()->isbn13(),
            'reason' => fake()->sentence(),
            'status' => PurchaseRequestStatus::Baru,
            'processed_by' => null,
            'note' => null,
            'book_id' => null,
            'requested_at' => now(),
        ];
    }

    /**
     * Indicate that the request has been purchased and linked to a book.
     */
    public function purchased(): static
    {
        return $this->state(fn (): array => [
            'status' => PurchaseRequestStatus::Dibeli,
        ]);
    }
}
