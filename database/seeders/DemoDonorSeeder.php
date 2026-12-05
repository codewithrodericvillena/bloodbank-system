<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDonorSeeder extends Seeder
{
    /**
     * Fake donors for local demos only: php artisan db:seed --class=DemoDonorSeeder
     */
    public function run(): void
    {
        User::factory()->count(40)->create();
    }
}
