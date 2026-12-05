<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function pastDrive(array $overrides = []): BloodDrive
{
    return BloodDrive::factory()->create(array_merge(['drive_date' => today()->subDay()], $overrides));
}

function setAppointmentStatus(User $admin, Appointment $appointment, string $status)
{
    return test()->actingAs($admin)->patch("/admin/appointments/{$appointment->id}/status", ['status' => $status]);
}

// ----------------------------------------------------------------- access

test('donors and guests cannot manage appointments', function () {
    $appointment = Appointment::factory()->create();

    $this->get('/admin/appointments')->assertRedirect('/login');

    $donor = User::factory()->create();
    $this->actingAs($donor)->get('/admin/appointments')->assertForbidden();
    setAppointmentStatus($donor, $appointment, 'confirmed')->assertForbidden();

    expect($appointment->refresh()->status)->toBe('pending');
});

// ------------------------------------------------------------------- list

test('admins see every booking with donor and drive', function () {
    $donor = User::factory()->create(['name' => 'Maria Santos', 'blood_type' => 'AB-']);
    $drive = BloodDrive::factory()->create(['title' => 'Faculty Drive']);
    Appointment::factory()->for($donor, 'donor')->for($drive, 'drive')->create();

    $this->actingAs($this->admin)->get('/admin/appointments')
        ->assertOk()
        ->assertSee('Maria Santos')
        ->assertSee('AB-')
        ->assertSee('Faculty Drive')
        ->assertSee('Pending');
});

test('bookings can be searched by donor name, email or contact number', function () {
    $maria = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria@example.com', 'contact_number' => '09170000001']);
    $pedro = User::factory()->create(['name' => 'Pedro Reyes', 'email' => 'pedro@example.com', 'contact_number' => '09170000002']);
    $mariaBooking = Appointment::factory()->for($maria, 'donor')->create();
    $pedroBooking = Appointment::factory()->for($pedro, 'donor')->create();

    $ids = fn (string $query) => $this->actingAs($this->admin)->get("/admin/appointments?search={$query}")
        ->viewData('appointments')->pluck('id')->all();

    expect($ids('maria'))->toBe([$mariaBooking->id])
        ->and($ids('pedro%40example.com'))->toBe([$pedroBooking->id])
        ->and($ids('09170000002'))->toBe([$pedroBooking->id]);
});

test('bookings can be filtered by drive and by status', function () {
    $driveA = BloodDrive::factory()->create();
    $driveB = BloodDrive::factory()->create();
    $a = Appointment::factory()->for($driveA, 'drive')->create(['status' => 'pending']);
    $b = Appointment::factory()->for($driveB, 'drive')->create(['status' => 'confirmed']);

    $ids = fn (string $query) => $this->actingAs($this->admin)->get("/admin/appointments?{$query}")
        ->viewData('appointments')->pluck('id')->all();

    expect($ids("drive={$driveA->id}"))->toBe([$a->id])
        ->and($ids('status=confirmed'))->toBe([$b->id])
        ->and($ids("drive={$driveB->id}&status=pending"))->toBe([]);
});

test('invalid filters are rejected', function (string $query, string $field) {
    $this->actingAs($this->admin)->from('/admin/appointments')->get("/admin/appointments?{$query}")->assertSessionHasErrors($field);
})->with([
    'unknown status' => ['status=maybe', 'status'],
    'unknown drive' => ['drive=9999', 'drive'],
]);

test('the list is paginated', function () {
    Appointment::factory()->count(25)->create();

    $list = $this->actingAs($this->admin)->get('/admin/appointments')->viewData('appointments');

    expect($list)->toHaveCount(20)->and($list->total())->toBe(25);
});

test('the dashboard links to appointments and counts the pending ones', function () {
    Appointment::factory()->count(3)->create(['status' => 'pending']);
    Appointment::factory()->create(['status' => 'confirmed']);

    $this->actingAs($this->admin)->get('/admin')->assertSee('3 pending');
});

// ---------------------------------------------------------------- actions

test('a pending booking can be confirmed', function () {
    $appointment = Appointment::factory()->create();

    setAppointmentStatus($this->admin, $appointment, 'confirmed')->assertSessionHasNoErrors();

    expect($appointment->refresh()->status)->toBe('confirmed');
});

test('a booking can be cancelled by the clinic, which frees the slot', function (string $from) {
    $drive = BloodDrive::factory()->create(['slots_available' => 1]);
    $appointment = Appointment::factory()->for($drive, 'drive')->create(['status' => $from]);

    expect($drive->slotsLeft())->toBe(0);

    setAppointmentStatus($this->admin, $appointment, 'cancelled')->assertSessionHasNoErrors();

    expect($appointment->refresh()->status)->toBe('cancelled')
        ->and($drive->slotsLeft())->toBe(1);
})->with(['pending', 'confirmed']);

test('a no-show can be recorded once the drive day has come', function (string $from) {
    $appointment = Appointment::factory()->for(pastDrive(), 'drive')->create(['status' => $from]);

    setAppointmentStatus($this->admin, $appointment, 'no_show')->assertSessionHasNoErrors();

    expect($appointment->refresh()->status)->toBe('no_show');
})->with(['pending', 'confirmed']);

test('a no-show can be recorded on the day of the drive itself', function () {
    $appointment = Appointment::factory()->for(BloodDrive::factory()->create(['drive_date' => today()]), 'drive')->create();

    setAppointmentStatus($this->admin, $appointment, 'no_show')->assertSessionHasNoErrors();

    expect($appointment->refresh()->status)->toBe('no_show');
});

test('a donor cannot be a no-show for a drive that has not happened yet', function () {
    $appointment = Appointment::factory()->for(BloodDrive::factory()->create(['drive_date' => today()->addDay()]), 'drive')->create();

    setAppointmentStatus($this->admin, $appointment, 'no_show')
        ->assertSessionHasErrors(['status' => 'A pending appointment cannot be changed to no show.']);

    expect($appointment->refresh()->status)->toBe('pending');
});

test('completed, cancelled and no-show bookings are final', function (string $final, string $to) {
    $appointment = Appointment::factory()->for(pastDrive(), 'drive')->create(['status' => $final]);

    setAppointmentStatus($this->admin, $appointment, $to)->assertSessionHasErrors('status');

    expect($appointment->refresh()->status)->toBe($final);
})->with([
    ['completed', 'cancelled'],
    ['cancelled', 'confirmed'],
    ['no_show', 'confirmed'],
    ['confirmed', 'confirmed'],
]);

test('completed can only be set by logging the donation, not by hand', function () {
    $appointment = Appointment::factory()->create(['status' => 'confirmed']);

    setAppointmentStatus($this->admin, $appointment, 'completed')->assertSessionHasErrors('status');

    expect($appointment->refresh()->status)->toBe('confirmed');
});

test('only the allowed actions are shown as buttons', function () {
    $confirmed = Appointment::factory()->create(['status' => 'confirmed']);
    $final = Appointment::factory()->create(['status' => 'cancelled']);

    $html = $this->actingAs($this->admin)->get('/admin/appointments')->getContent();

    expect($html)->toContain("/admin/appointments/{$confirmed->id}/status")
        ->not->toContain("/admin/appointments/{$final->id}/status");
});

test('risky actions ask for confirmation through data-confirm', function () {
    Appointment::factory()->create();

    $this->actingAs($this->admin)->get('/admin/appointments')
        ->assertSee('data-confirm="Cancel this appointment? This cannot be undone."', false)
        ->assertDontSee('confirm(', false);
});
