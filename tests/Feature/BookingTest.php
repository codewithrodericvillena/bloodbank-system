<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\User;

function eligibleDonor(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'date_of_birth' => today()->subYears(30)->format('Y-m-d'),
        'weight_kg' => 70,
    ], $overrides));
}

function book(User $donor, BloodDrive|int $drive)
{
    return test()->actingAs($donor)->post('/appointments', [
        'blood_drive_id' => $drive instanceof BloodDrive ? $drive->id : $drive,
    ]);
}

test('guests are sent to the login page', function () {
    $this->get('/appointments')->assertRedirect('/login');
    $this->post('/appointments', ['blood_drive_id' => 1])->assertRedirect('/login');
});

test('admins cannot book appointments', function () {
    $admin = User::factory()->admin()->create();
    $drive = BloodDrive::factory()->create();

    $this->actingAs($admin)->get('/appointments')->assertForbidden();
    book($admin, $drive)->assertForbidden();

    expect(Appointment::count())->toBe(0);
});

test('the page lists open drives with their free slots', function () {
    $open = BloodDrive::factory()->create(['title' => 'Open Drive', 'slots_available' => 5]);
    Appointment::factory()->for($open, 'drive')->count(2)->create();
    BloodDrive::factory()->create(['title' => 'Cancelled Drive', 'status' => 'cancelled']);
    BloodDrive::factory()->create(['title' => 'Past Drive', 'drive_date' => today()->subDay()]);

    $this->actingAs(eligibleDonor())->get('/appointments')
        ->assertOk()
        ->assertSee('Open Drive')
        ->assertSee('3 slots left')
        ->assertDontSee('Cancelled Drive')
        ->assertDontSee('Past Drive');
});

test('an eligible donor can book a drive', function () {
    $donor = eligibleDonor();
    $drive = BloodDrive::factory()->create(['title' => 'Campus Drive']);

    book($donor, $drive)
        ->assertSessionHasNoErrors()
        ->assertRedirect('/appointments')
        ->assertSessionHas('status');

    $appointment = Appointment::first();

    expect($appointment->donor_id)->toBe($donor->id)
        ->and($appointment->blood_drive_id)->toBe($drive->id)
        ->and($appointment->status)->toBe('pending');

    $this->actingAs($donor)->get('/appointments')->assertSee('Campus Drive')->assertSee('Pending')->assertSee('You are booked');
});

test('an ineligible donor cannot book and is told why', function () {
    $donor = eligibleDonor(['weight_kg' => 45]);
    $drive = BloodDrive::factory()->create();

    book($donor, $drive)->assertSessionHasErrors(['booking' => 'Donors should weigh at least 50 kg to safely donate a standard unit of blood.']);

    expect(Appointment::count())->toBe(0);
});

test('a donor without a birth date cannot book yet', function () {
    $donor = eligibleDonor(['date_of_birth' => null]);

    book($donor, BloodDrive::factory()->create())->assertSessionHasErrors('booking');

    expect(Appointment::count())->toBe(0);
});

test('eligibility is judged on the day of the drive, not today', function () {
    $donor = eligibleDonor();
    $donor->forceFill(['last_donation_date' => today()->subDays(30)])->save();

    $soon = BloodDrive::factory()->create(['drive_date' => today()->addDays(10)]);   // only 40 days after donating
    $later = BloodDrive::factory()->create(['drive_date' => today()->addDays(70)]);  // 100 days after donating

    book($donor, $soon)->assertSessionHasErrors('booking');
    book($donor, $later)->assertSessionHasNoErrors();

    expect(Appointment::count())->toBe(1)
        ->and(Appointment::first()->blood_drive_id)->toBe($later->id);
});

test('the page explains why a drive cannot be booked, and hides its button', function () {
    $donor = eligibleDonor(['weight_kg' => 45]);
    $drive = BloodDrive::factory()->create();

    $this->actingAs($donor)->get('/appointments')
        ->assertSee('Not eligible on this date:')
        ->assertDontSee('name="blood_drive_id" value="'.$drive->id.'"', false);
});

test('a fully booked drive cannot be booked', function () {
    $drive = BloodDrive::factory()->create(['slots_available' => 1]);
    Appointment::factory()->for($drive, 'drive')->create();

    book(eligibleDonor(), $drive)->assertSessionHasErrors(['booking' => 'This blood drive is fully booked.']);

    expect(Appointment::count())->toBe(1);
    $this->actingAs(eligibleDonor())->get('/appointments')->assertSee('Fully booked');
});

test('the last slot goes to the first donor only', function () {
    $drive = BloodDrive::factory()->create(['slots_available' => 1]);

    book(eligibleDonor(), $drive)->assertSessionHasNoErrors();
    book(eligibleDonor(), $drive)->assertSessionHasErrors('booking');

    expect(Appointment::active()->count())->toBe(1);
});

test('a drive that is not open cannot be booked', function (array $state) {
    $drive = BloodDrive::factory()->create($state);

    book(eligibleDonor(), $drive)->assertSessionHasErrors(['booking' => 'This blood drive is no longer open for booking.']);

    expect(Appointment::count())->toBe(0);
})->with([
    'cancelled' => [['status' => 'cancelled']],
    'completed' => [['status' => 'completed']],
    'ongoing' => [['status' => 'ongoing']],
    'in the past' => [['drive_date' => now()->subDays(2)]],
]);

test('a donor cannot book the same drive twice', function () {
    $donor = eligibleDonor();
    $drive = BloodDrive::factory()->create();

    book($donor, $drive)->assertSessionHasNoErrors();
    book($donor, $drive)->assertSessionHasErrors(['booking' => 'You already booked this blood drive.']);

    expect(Appointment::count())->toBe(1);
});

test('a donor can book again after cancelling', function () {
    $donor = eligibleDonor();
    $drive = BloodDrive::factory()->create();
    Appointment::factory()->for($donor, 'donor')->for($drive, 'drive')->create(['status' => 'cancelled']);

    book($donor, $drive)->assertSessionHasNoErrors();

    expect(Appointment::active()->count())->toBe(1);
});

test('a drive that does not exist is rejected', function () {
    book(eligibleDonor(), 9999)->assertSessionHasErrors('blood_drive_id');
});

test('donors only see their own appointments', function () {
    $mine = Appointment::factory()
        ->for(eligibleDonor(), 'donor')
        ->for(BloodDrive::factory()->create(['title' => 'My Own Drive']), 'drive')
        ->create();
    Appointment::factory()
        ->for(BloodDrive::factory()->create(['title' => 'Somebody Elses Drive']), 'drive')
        ->create();

    // The drive list shows every open drive; only the appointments list is personal.
    $appointments = $this->actingAs($mine->donor)->get('/appointments')->assertSee('My Own Drive')->viewData('appointments');

    expect($appointments->pluck('id')->all())->toBe([$mine->id]);
});

test('appointments are listed newest drive first', function () {
    $donor = eligibleDonor();
    $near = Appointment::factory()->for($donor, 'donor')->for(BloodDrive::factory()->create(['drive_date' => today()->addDays(5)]), 'drive')->create();
    $far = Appointment::factory()->for($donor, 'donor')->for(BloodDrive::factory()->create(['drive_date' => today()->addDays(40)]), 'drive')->create();

    $list = $this->actingAs($donor)->get('/appointments')->viewData('appointments');

    expect($list->pluck('id')->all())->toBe([$far->id, $near->id]);
});

test('donors see the appointments link, admins do not', function () {
    $this->actingAs(eligibleDonor())->get('/profile')->assertSee(route('appointments.index'));
    $this->actingAs(User::factory()->admin()->create())->get('/profile')->assertDontSee(route('appointments.index'));
});
