<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\User;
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
        $startDate = now()->addDays(fake()->numberBetween(1, 30))->startOfDay();
        $durationInDays = fake()->numberBetween(1, 14);
        $dailyPrice = fake()->randomFloat(2, 5, 250);

        return [
            'equipment_id' => Equipment::factory(),
            'renter_id' => User::factory(),
            'start_date' => $startDate->toDateString(),
            'end_date' => $startDate->copy()->addDays($durationInDays)->toDateString(),
            'daily_price' => $dailyPrice,
            'total_price' => number_format($dailyPrice * $durationInDays, 2, '.', ''),
            'status' => Reservation::STATUS_PENDING,
            'message' => fake()->optional()->sentence(),
        ];
    }
}
