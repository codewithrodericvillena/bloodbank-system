<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\User;

function healthyDonor(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'date_of_birth' => today()->subYears(30)->format('Y-m-d'),
        'weight_kg' => 70,
    ], $overrides));
}

function bookingFor(User $donor, ?BloodDrive $drive = null, string $status = 'pending'): Appointment
{
    return Appointment::factory()
        ->for($donor, 'donor')
        ->for($drive ?? BloodDrive::factory()->create(), 'drive')
        ->create(['status' => $status]);
}

function cancelIt(User $user, Appointment $appointment)
{
    return test()->actingAs($user)->patch("/appointments/{$appointment->id}/cancel");
}

function moveIt(User $user, Appointment $appointment, BloodDrive|int $drive)
{
    return test()->actingAs($user)->patch("/appointments/{$appointment->id}/reschedule", [
        'blood_drive_id' => $drive instanceof BloodDrive ? $drive->id : $drive,
    ]);
}

// ---------------------------------------------------------------- cancel

test('guests and admins cannot cancel or move bookings', function () {
    $appointment = bookingFor(healthyDonor());
    $drive = BloodDrive::factory()->create();

    $this->patch("/appointments/{$appointment->id}/cancel")->assertRedirect('/login');
    $this->patch("/appointments/{$appointment->id}/reschedule", ['blood_drive_id' => $drive->id])->assertRedirect('/login');

    $admin = User::factory()->admin()->create();
    cancelIt($admin, $appointment)->assertForbidden();
    moveIt($admin, $appointment, $drive)->assertForbidden();

    expect($appointment->refresh()->status)->toBe('pending');
});

test('a donor can cancel their own booking and the slot is freed', function () {
    $donor = healthyDonor();
    $drive = BloodDrive::factory()->create(['slots_available' => 1]);
    $appointment = bookingFor($donor, $drive);

    expect($drive->slotsLeft())->toBe(0);

    cancelIt($donor, $appointment)->assertRedirect('/appointments')->assertSessionHas('status', 'Appointment cancelled.');

    expect($appointment->refresh()->status)->toBe('cancelled')
        ->and($drive->slotsLeft())->toBe(1);
});

test('after cancelling, the donor can book the same drive again', function () {
    $donor = healthyDonor();
    $drive = BloodDrive::factory()->create();
    $appointment = bookingFor($donor, $drive);

    cancelIt($donor, $appointment);
    $this->post('/appointments', ['blood_drive_id' => $drive->id])->assertSessionHasNoErrors();

    expect(Appointment::active()->count())->toBe(1);
});

test('a donor cannot touch somebody elses booking', function () {
    $victim = bookingFor(healthyDonor());
    $attacker = healthyDonor();
    $drive = BloodDrive::factory()->create();

    cancelIt($attacker, $victim)->assertNotFound();
    moveIt($attacker, $victim, $drive)->assertNotFound();

    expect($victim->refresh()->status)->toBe('pending');
});

test('finished or already cancelled bookings cannot be cancelled', function (string $status) {
    $donor = healthyDonor();
    $appointment = bookingFor($donor, null, $status);

    cancelIt($donor, $appointment)->assertSessionHasErrors(['booking' => 'This appointment can no longer be changed.']);

    expect($appointment->refresh()->status)->toBe($status);
})->with(['completed', 'no_show', 'cancelled']);

test('a booking for a drive in the past cannot be cancelled', function () {
    $donor = healthyDonor();
    $appointment = bookingFor($donor, BloodDrive::factory()->create(['drive_date' => today()->subDay()]));

    cancelIt($donor, $appointment)->assertSessionHasErrors('booking');

    expect($appointment->refresh()->status)->toBe('pending');
});

test('a booking for a drive happening today can still be cancelled', function () {
    $donor = healthyDonor();
    $appointment = bookingFor($donor, BloodDrive::factory()->create(['drive_date' => today()]));

    cancelIt($donor, $appointment)->assertSessionHasNoErrors();

    expect($appointment->refresh()->status)->toBe('cancelled');
});

// ------------------------------------------------------------ reschedule

test('a donor can move a booking to another drive', function () {
    $donor = healthyDonor();
    $old = BloodDrive::factory()->create(['slots_available' => 1]);
    $new = BloodDrive::factory()->create(['title' => 'New Drive', 'slots_available' => 5]);
    $appointment = bookingFor($donor, $old);

    moveIt($donor, $appointment, $new)
        ->assertSessionHasNoErrors()
        ->assertRedirect('/appointments');

    expect($appointment->refresh()->status)->toBe('cancelled')
        ->and($old->slotsLeft())->toBe(1)
        ->and($new->slotsLeft())->toBe(4)
        ->and($donor->appointments()->active()->count())->toBe(1)
        ->and($donor->appointments()->active()->first()->blood_drive_id)->toBe($new->id);
});

test('a confirmed booking stays confirmed after moving', function () {
    $donor = healthyDonor();
    $appointment = bookingFor($donor, null, 'confirmed');
    $new = BloodDrive::factory()->create();

    moveIt($donor, $appointment, $new)->assertSessionHasNoErrors();

    expect($donor->appointments()->active()->first()->status)->toBe('confirmed');
});

test('a failed move never loses the original booking', function (callable $makeTarget, string $message) {
    $donor = healthyDonor();
    $appointment = bookingFor($donor);
    $target = $makeTarget($donor);

    moveIt($donor, $appointment, $target)->assertSessionHasErrors(['booking' => $message]);

    expect($appointment->refresh()->status)->toBe('pending')
        ->and($donor->appointments()->active()->count())->toBe(1)
        ->and(Appointment::count())->toBe(1 + ($target->appointments()->count()));
})->with([
    'drive is full' => [
        function () {
            $full = BloodDrive::factory()->create(['slots_available' => 1]);
            Appointment::factory()->for($full, 'drive')->create();

            return $full;
        },
        'This blood drive is fully booked.',
    ],
    'drive is cancelled' => [fn () => BloodDrive::factory()->create(['status' => 'cancelled']), 'This blood drive is no longer open for booking.'],
    'drive is in the past' => [fn () => BloodDrive::factory()->create(['drive_date' => today()->subDay()]), 'This blood drive is no longer open for booking.'],
]);

test('a donor cannot move to a drive they already booked', function () {
    $donor = healthyDonor();
    $first = bookingFor($donor);
    $second = bookingFor($donor);

    moveIt($donor, $first, $second->drive)->assertSessionHasErrors(['booking' => 'You already booked this blood drive.']);

    expect($donor->appointments()->active()->count())->toBe(2);
});

test('a donor cannot move to the drive they are already booked for', function () {
    $donor = healthyDonor();
    $appointment = bookingFor($donor);

    moveIt($donor, $appointment, $appointment->drive)->assertSessionHasErrors(['booking' => 'You are already booked for this blood drive.']);

    expect($appointment->refresh()->status)->toBe('pending');
});

test('the new drive date must also pass the eligibility check', function () {
    $donor = healthyDonor();
    $donor->forceFill(['last_donation_date' => today()->subDays(30)])->save();

    $far = BloodDrive::factory()->create(['drive_date' => today()->addDays(80)]);
    $appointment = bookingFor($donor, $far);
    $tooSoon = BloodDrive::factory()->create(['drive_date' => today()->addDays(10)]);

    moveIt($donor, $appointment, $tooSoon)->assertSessionHasErrors('booking');

    expect($appointment->refresh()->status)->toBe('pending');
});

test('finished bookings cannot be moved', function () {
    $donor = healthyDonor();
    $appointment = bookingFor($donor, null, 'completed');

    moveIt($donor, $appointment, BloodDrive::factory()->create())
        ->assertSessionHasErrors(['booking' => 'This appointment can no longer be changed.']);
});

test('moving to a drive that does not exist is rejected', function () {
    $donor = healthyDonor();
    $appointment = bookingFor($donor);

    moveIt($donor, $appointment, 9999)->assertSessionHasErrors('blood_drive_id');

    expect($appointment->refresh()->status)->toBe('pending');
});

// ------------------------------------------------------------------ page

test('the page offers cancel and reschedule only for changeable bookings', function () {
    $donor = healthyDonor();
    $live = bookingFor($donor);
    $done = bookingFor($donor, null, 'completed');
    BloodDrive::factory()->create(['title' => 'Another Option']);

    $this->actingAs($donor)->get('/appointments')
        ->assertSee("/appointments/{$live->id}/cancel", false)
        ->assertSee("/appointments/{$live->id}/reschedule", false)
        ->assertSee('Another Option')
        ->assertDontSee("/appointments/{$done->id}/cancel", false);
});

test('the reschedule list leaves out full, already booked and ineligible drives', function () {
    $donor = healthyDonor();
    $current = bookingFor($donor, BloodDrive::factory()->create(['title' => 'Current Drive']));
    bookingFor($donor, BloodDrive::factory()->create(['title' => 'Already Booked Drive']));

    $full = BloodDrive::factory()->create(['title' => 'Full Drive', 'slots_available' => 1]);
    Appointment::factory()->for($full, 'drive')->create();
    BloodDrive::factory()->create(['title' => 'Free Drive']);

    $html = $this->actingAs($donor)->get('/appointments')->getContent();

    // Only look inside this booking's reschedule dropdown.
    preg_match('/reschedule".*?<select.*?<\/select>/s', $html, $dropdown);

    expect($dropdown[0])->toContain('Free Drive')
        ->not->toContain('Full Drive')
        ->not->toContain('Already Booked Drive')
        ->not->toContain('Current Drive');
});

test('cancelling asks for confirmation through data-confirm', function () {
    $donor = healthyDonor();
    bookingFor($donor);

    $this->actingAs($donor)->get('/appointments')
        ->assertSee('data-confirm="Cancel this appointment?"', false)
        ->assertDontSee('confirm(', false);
});
