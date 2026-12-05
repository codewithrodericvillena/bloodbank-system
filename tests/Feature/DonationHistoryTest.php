<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Database\QueryException;

// ------------------------------------------------------------ the table

test('a donation belongs to a donor and can link an appointment and a blood unit', function () {
    $donor = User::factory()->create();
    $appointment = Appointment::factory()->for($donor, 'donor')->create();
    $unit = BloodUnit::factory()->for($donor, 'donor')->create();

    $donation = Donation::factory()->for($donor, 'donor')->create([
        'appointment_id' => $appointment->id,
        'blood_unit_id' => $unit->id,
    ]);

    expect($donation->donor->is($donor))->toBeTrue()
        ->and($donation->appointment->is($appointment))->toBeTrue()
        ->and($donation->bloodUnit->is($unit))->toBeTrue()
        ->and($donor->donations)->toHaveCount(1)
        ->and($donation->volume_ml)->toBe(450);
});

test('walk-in donations have no appointment or unit', function () {
    $donation = Donation::factory()->create();

    expect($donation->appointment_id)->toBeNull()
        ->and($donation->blood_unit_id)->toBeNull()
        ->and($donation->appointment)->toBeNull();
});

test('a donor with donations cannot be deleted', function () {
    $donation = Donation::factory()->create();

    $donation->donor->delete();
})->throws(QueryException::class);

test('deleting the appointment or the unit keeps the donation record', function () {
    $donor = User::factory()->create();
    $appointment = Appointment::factory()->for($donor, 'donor')->create();
    $unit = BloodUnit::factory()->for($donor, 'donor')->create();
    $donation = Donation::factory()->for($donor, 'donor')->create([
        'appointment_id' => $appointment->id,
        'blood_unit_id' => $unit->id,
    ]);

    $appointment->delete();
    $unit->delete();

    $donation->refresh();

    expect($donation->exists)->toBeTrue()
        ->and($donation->appointment_id)->toBeNull()
        ->and($donation->blood_unit_id)->toBeNull();
});

test('a donation needs a real donor', function () {
    Donation::create(['donor_id' => 9999, 'donation_date' => '2026-01-01']);
})->throws(QueryException::class);

// ------------------------------------------------------------- the page

test('guests are sent to the login page and admins are blocked', function () {
    $this->get('/history')->assertRedirect('/login');
    $this->actingAs(User::factory()->admin()->create())->get('/history')->assertForbidden();
});

test('a new donor sees an empty state and zero totals', function () {
    $this->actingAs(User::factory()->create())->get('/history')
        ->assertOk()
        ->assertSee('You have not donated yet.')
        ->assertSee('Book your first donation');
});

test('the history shows totals and each donation', function () {
    $donor = User::factory()->create();
    $drive = BloodDrive::factory()->create(['title' => 'Campus Drive', 'location' => 'Gymnasium']);
    $appointment = Appointment::factory()->for($donor, 'donor')->for($drive, 'drive')->create();

    Donation::factory()->for($donor, 'donor')->create([
        'appointment_id' => $appointment->id,
        'donation_date' => '2026-03-10',
        'volume_ml' => 450,
        'notes' => 'Felt great',
    ]);
    Donation::factory()->for($donor, 'donor')->create(['donation_date' => '2025-11-02', 'volume_ml' => 350]);

    $response = $this->actingAs($donor)->get('/history')
        ->assertOk()
        ->assertSee('March 10, 2026')
        ->assertSee('Campus Drive')
        ->assertSee('Gymnasium')
        ->assertSee('Felt great')
        ->assertSee('Walk-in donation')
        ->assertSee('800')
        ->assertSee('450 ml')
        ->assertSee('350 ml');

    expect($response->viewData('count'))->toBe(2)
        ->and($response->viewData('totalMl'))->toBe(800);
});

test('donors only see their own donations', function () {
    $mine = User::factory()->create();
    Donation::factory()->for($mine, 'donor')->create(['donation_date' => '2026-01-05', 'notes' => 'My own note']);
    Donation::factory()->create(['donation_date' => '2026-02-06', 'notes' => 'Somebody elses note']);

    $response = $this->actingAs($mine)->get('/history')->assertSee('My own note')->assertDontSee('Somebody elses note');

    expect($response->viewData('count'))->toBe(1);
});

test('donations are listed newest first', function () {
    $donor = User::factory()->create();
    $old = Donation::factory()->for($donor, 'donor')->create(['donation_date' => '2024-01-01']);
    $new = Donation::factory()->for($donor, 'donor')->create(['donation_date' => '2026-01-01']);
    $mid = Donation::factory()->for($donor, 'donor')->create(['donation_date' => '2025-01-01']);

    $list = $this->actingAs($donor)->get('/history')->viewData('donations');

    expect($list->pluck('id')->all())->toBe([$new->id, $mid->id, $old->id]);
});

test('the history is paginated and totals cover every page', function () {
    $donor = User::factory()->create();
    Donation::factory()->for($donor, 'donor')->count(20)->create();

    $response = $this->actingAs($donor)->get('/history');

    expect($response->viewData('donations'))->toHaveCount(15)
        ->and($response->viewData('count'))->toBe(20)
        ->and($response->viewData('totalMl'))->toBe(9000);
});

test('donors see the history link, admins do not', function () {
    $this->actingAs(User::factory()->create())->get('/profile')->assertSee(route('history'));
    $this->actingAs(User::factory()->admin()->create())->get('/profile')->assertDontSee(route('history'));
});
