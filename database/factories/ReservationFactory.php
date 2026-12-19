<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\Member;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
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
            'book_id' => Book::factory(),
            'copy_id' => null,
            'reserved_at' => now(),
            'hold_until' => null,
            'status' => ReservationStatus::Antre,
        ];
    }

    /**
     * Indicate that the reservation is ready to be picked up.
     */
    public function ready(): static
    {
        return $this->state(fn (): array => [
            'status' => ReservationStatus::SiapDiambil,
            'hold_until' => today()->addDays(2)->toDateString(),
        ]);
    }
}
