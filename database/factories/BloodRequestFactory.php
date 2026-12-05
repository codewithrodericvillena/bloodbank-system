<?php

namespace Database\Factories;

use App\Models\BloodRequest;
use App\Models\BloodUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BloodRequest>
 */
class BloodRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requested_blood_type' => fake()->randomElement(BloodUnit::BLOOD_TYPES),
            'units_needed' => fake()->numberBetween(1, 4),
            'urgency' => 'moderate',
            'patient_note' => fake()->sentence(4),
            'status' => 'open',
        ];
    }
}
