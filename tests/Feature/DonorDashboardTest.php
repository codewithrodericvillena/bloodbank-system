<?php

use App\Models\BloodDrive;
use App\Models\User;

test('guests are sent to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('admins are sent to the admin dashboard', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/dashboard')
        ->assertRedirect(route('admin.dashboard'));
});

test('donors see a welcome and their details', function () {
    $donor = User::factory()->create([
        'name' => 'Maria Santos',
        'blood_type' => 'AB-',
        'weight_kg' => 61.5,
        'date_of_birth' => today()->subYears(30)->format('Y-m-d'),
    ]);

    $this->actingAs($donor)->get('/dashboard')
        ->assertOk()
        ->assertSee('Welcome back, Maria Santos.')
        ->assertSee('AB-')
        ->assertSee('61.50 kg')
        ->assertSee('Eligible');
});

test('an eligible donor sees no countdown', function () {
    $donor = User::factory()->create([
        'date_of_birth' => today()->subYears(30)->format('Y-m-d'),
        'weight_kg' => 70,
    ]);

    $this->actingAs($donor)->get('/dashboard')
        ->assertSee('You currently meet the basic eligibility requirements')
        ->assertDontSee('until you can donate again');
});

test('a recent donor sees a countdown to the next donation', function () {
    $donor = User::factory()->create([
        'date_of_birth' => today()->subYears(30)->format('Y-m-d'),
        'weight_kg' => 70,
    ]);
    $donor->forceFill(['last_donation_date' => today()->subDays(67)])->save();

    $this->actingAs($donor)->get('/dashboard')
        ->assertSee('Not eligible')
        ->assertSee('23 days')
        ->assertSee('until you can donate again');
});

test('the countdown says "1 day" in the singular', function () {
    $donor = User::factory()->create([
        'date_of_birth' => today()->subYears(30)->format('Y-m-d'),
        'weight_kg' => 70,
    ]);
    $donor->forceFill(['last_donation_date' => today()->subDays(89)])->save();

    $this->actingAs($donor)->get('/dashboard')->assertSee('1 day')->assertDontSee('1 days');
});

test('donors are told which profile details are missing', function () {
    $donor = User::factory()->create([
        'date_of_birth' => null,
        'weight_kg' => null,
        'blood_type' => 'Unknown',
    ]);

    $this->actingAs($donor)->get('/dashboard')
        ->assertSee('Complete your profile')
        ->assertSee('date of birth, weight, blood type')
        ->assertSee('Unknown');
});

test('a complete profile shows no reminder', function () {
    $donor = User::factory()->create([
        'date_of_birth' => today()->subYears(30)->format('Y-m-d'),
        'weight_kg' => 70,
        'blood_type' => 'O+',
        'contact_number' => '09171234567',
    ]);

    $this->actingAs($donor)->get('/dashboard')->assertDontSee('Complete your profile');
});

test('only open future drives are listed, soonest first, five at most', function () {
    $donor = User::factory()->create();

    BloodDrive::factory()->create(['title' => 'Cancelled Drive', 'status' => 'cancelled']);
    BloodDrive::factory()->create(['title' => 'Completed Drive', 'status' => 'completed']);
    BloodDrive::factory()->create(['title' => 'Past Drive', 'drive_date' => today()->subDay()]);
    BloodDrive::factory()->create(['title' => 'Later Drive', 'drive_date' => today()->addDays(20)]);
    BloodDrive::factory()->create(['title' => 'Sooner Drive', 'drive_date' => today()->addDays(5)]);

    $response = $this->actingAs($donor)->get('/dashboard')
        ->assertSee('Sooner Drive')
        ->assertSee('Later Drive')
        ->assertDontSee('Cancelled Drive')
        ->assertDontSee('Completed Drive')
        ->assertDontSee('Past Drive');

    expect($response->viewData('drives')->pluck('title')->all())->toBe(['Sooner Drive', 'Later Drive']);

    BloodDrive::factory()->count(8)->create();

    expect($this->actingAs($donor)->get('/dashboard')->viewData('drives'))->toHaveCount(5);
});

test('a drive happening today is still listed', function () {
    BloodDrive::factory()->create(['title' => 'Today Drive', 'drive_date' => today()]);

    $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee('Today Drive');
});

test('the dashboard says so when there are no drives', function () {
    $this->actingAs(User::factory()->create())->get('/dashboard')
        ->assertSee('No blood drives are scheduled right now');
});
