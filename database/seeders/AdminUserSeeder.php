<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Create (or update) the first admin account from the .env settings.
     */
    public function run(): void
    {
        $config = config('bloodbank.admin');

        if (empty($config['email']) || empty($config['password'])) {
            $this->command?->warn('Skipped: set ADMIN_EMAIL and ADMIN_PASSWORD in .env first.');

            return;
        }

        // forceFill: role is deliberately not mass-assignable (see User #[Fillable]).
        User::firstOrNew(['email' => $config['email']])->forceFill([
            'name' => $config['name'],
            'password' => $config['password'],
            'role' => 'admin',
            'email_verified_at' => now(),
        ])->save();

        $this->command?->info("Admin account ready: {$config['email']}");
    }
}
