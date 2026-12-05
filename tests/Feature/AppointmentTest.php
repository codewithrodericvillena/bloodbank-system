<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\User;
use Illuminate\Database\QueryException;

test('an appointment links a donor to a blood drive', function () {
    $donor = User::factory()->create();
    $drive = BloodDrive::factory()->create();

    $appointment = Appointment::factory()->for($donor, 'donor')->for($drive, 'drive')->create();

    expect($appointment->status)->toBe('pending')
        ->and($appointment->donor->is($donor))->toBeTrue()
        ->and($appointment->drive->is($drive))->toBeTrue()
        ->and($donor->appointments)->toHaveCount(1)
        ->and($drive->appointments)->toHaveCount(1);
});

test('a donor can have only one active booking per drive', function (string $first, string $second) {
    $donor = User::factory()->create();
    $drive = BloodDrive::factory()->create();

    Appointment::factory()->for($donor, 'donor')->for($drive, 'drive')->create(['status' => $first]);
    Appointment::factory()->for($donor, 'donor')->for($drive, 'drive')->create(['status' => $second]);
})->with([
    ['pending', 'pending'],
    ['pending', 'confirmed'],
    ['confirmed', 'pending'],
])->throws(QueryException::class);

test('a donor can book again after cancelling', function () {
    $donor = User::factory()->create();
    $drive = BloodDrive::factory()->create();

    Appointment::factory()->for($donor, 'donor')->for($drive, 'drive')->create(['status' => 'cancelled']);
    Appointment::factory()->for($donor, 'donor')->for($drive, 'drive')->create(['status' => 'cancelled']);
    Appointment::factory()->for($donor, 'donor')->for($drive, 'drive')->create(['status' => 'pending']);

    expect(Appointment::count())->toBe(3);
});

test('different donors can book the same drive, and one donor several drives', function () {
    $drive = BloodDrive::factory()->create();

    Appointment::factory()->for($drive, 'drive')->count(2)->create();
    Appointment::factory()->for(User::factory()->create(), 'donor')->count(2)->create();

    expect(Appointment::count())->toBe(4);
});

test('the active scope only returns pending and confirmed bookings', function () {
    foreach (Appointment::STATUSES as $status) {
        Appointment::factory()->create(['status' => $status]);
    }

    expect(Appointment::active()->pluck('status')->sort()->values()->all())->toBe(['confirmed', 'pending']);
});

test('slots left are the drive slots minus active bookings', function () {
    $drive = BloodDrive::factory()->create(['slots_available' => 3]);

    Appointment::factory()->for($drive, 'drive')->create(['status' => 'pending']);
    Appointment::factory()->for($drive, 'drive')->create(['status' => 'confirmed']);
    Appointment::factory()->for($drive, 'drive')->create(['status' => 'cancelled']);
    Appointment::factory()->for($drive, 'drive')->create(['status' => 'no_show']);

    expect($drive->slotsLeft())->toBe(1);
});

test('slots left never go below zero', function () {
    $drive = BloodDrive::factory()->create(['slots_available' => 1]);

    Appointment::factory()->for($drive, 'drive')->count(2)->create();

    expect($drive->slotsLeft())->toBe(0);
});

test('withSlotCount counts bookings for every drive in one query', function () {
    $busy = BloodDrive::factory()->create(['slots_available' => 5]);
    $empty = BloodDrive::factory()->create(['slots_available' => 5]);
    Appointment::factory()->for($busy, 'drive')->count(2)->create();

    $drives = BloodDrive::withSlotCount()->get()->keyBy('id');

    expect($drives[$busy->id]->active_appointments_count)->toBe(2)
        ->and($drives[$busy->id]->slotsLeft())->toBe(3)
        ->and($drives[$empty->id]->slotsLeft())->toBe(5);
});

test('a drive that has bookings cannot be deleted', function () {
    $appointment = Appointment::factory()->create();

    $appointment->drive->delete();
})->throws(QueryException::class);

test('deleting a donor deletes their bookings', function () {
    $appointment = Appointment::factory()->create();

    $appointment->donor->delete();

    expect(Appointment::count())->toBe(0);
});

test('only known statuses are accepted', function () {
    Appointment::factory()->create(['status' => 'maybe']);
})->throws(QueryException::class);

test('the dashboard shows how many slots are left', function () {
    $drive = BloodDrive::factory()->create(['title' => 'Almost Full Drive', 'slots_available' => 3]);
    Appointment::factory()->for($drive, 'drive')->count(2)->create();

    $full = BloodDrive::factory()->create(['title' => 'Full Drive', 'slots_available' => 1]);
    Appointment::factory()->for($full, 'drive')->create();

    $this->actingAs(User::factory()->create())->get('/dashboard')
        ->assertSee('1 slot left')
        ->assertSee('Fully booked');
});
