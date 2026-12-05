<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donor_id' => User::factory(),
            'blood_drive_id' => BloodDrive::factory(),
            'status' => 'pending',
        ];
    }
}
