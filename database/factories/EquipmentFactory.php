<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'name' => fake()->words(3, true),
            'description' => fake()->paragraph(),
            'category' => fake()->randomElement(Equipment::CATEGORIES),
            'brand' => fake()->optional()->company(),
            'power_watt' => fake()->optional(0.8)->numberBetween(100, 5000),
            'daily_price' => fake()->randomFloat(2, 5, 250),
            'location' => fake()->city(),
            'image' => null,
            'status' => Equipment::STATUS_DRAFT,
        ];
    }
}
