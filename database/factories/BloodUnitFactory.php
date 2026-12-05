<?php

namespace Database\Factories;

use App\Models\BloodUnit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BloodUnit>
 */
class BloodUnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $collected = fake()->dateTimeBetween('-30 days', 'now');

        return [
            'donor_id' => User::factory(),
            'blood_type' => fake()->randomElement(BloodUnit::BLOOD_TYPES),
            'units_available' => 1,
            'collection_date' => $collected->format('Y-m-d'),
            'expiration_date' => (clone $collected)->modify('+'.BloodUnit::SHELF_LIFE_DAYS.' days')->format('Y-m-d'),
            'status' => 'available',
        ];
    }
}
