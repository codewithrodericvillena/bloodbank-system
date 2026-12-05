<?php

namespace Database\Factories;

use App\Models\BloodDrive;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BloodDrive>
 */
class BloodDriveFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['Campus Blood Drive', 'Faculty Blood Donation', 'Student Blood Drive']).' '.fake()->year(),
            'drive_date' => fake()->dateTimeBetween('+3 days', '+60 days')->format('Y-m-d'),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'location' => fake()->randomElement(['Gymnasium', 'Clinic', 'Student Center', 'Covered Court']),
            'slots_available' => fake()->numberBetween(20, 80),
            'description' => fake()->sentence(),
            'status' => 'upcoming',
        ];
    }
}
