<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;

test('guests are sent to the login page', function () {
    $this->get('/admin')->assertRedirect('/login');
});

test('donors cannot open admin pages', function () {
    $donor = User::factory()->create();

    $this->actingAs($donor)->get('/admin')->assertForbidden();
});

test('admins can open the admin dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Admin Dashboard');
});

test('admins land on the admin dashboard after login', function () {
    $admin = User::factory()->admin()->create();

    $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('admin.dashboard', absolute: false));
});

test('donors land on their dashboard after login', function () {
    $donor = User::factory()->create();

    $this->post('/login', ['email' => $donor->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));
});

test('only admins see the admin link in the navigation', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee(route('admin.dashboard'));
    $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertSee(route('admin.dashboard'));
});

test('the seeder creates the admin account from config', function () {
    config(['bloodbank.admin' => ['name' => 'Clinic Admin', 'email' => 'admin@example.com', 'password' => 'secret-pass-123']]);

    $this->seed(AdminUserSeeder::class);

    $admin = User::where('email', 'admin@example.com')->first();

    expect($admin->isAdmin())->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Hash::check('secret-pass-123', $admin->password))->toBeTrue();
});

test('the seeder does nothing without credentials', function () {
    config(['bloodbank.admin' => ['name' => 'Clinic Admin', 'email' => null, 'password' => null]]);

    $this->seed(AdminUserSeeder::class);

    expect(User::count())->toBe(0);
});
