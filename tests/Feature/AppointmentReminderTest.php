<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Notifications\AppointmentReminder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;

function reminderBookingFor(string $driveDate, array $appointment = [], array $drive = []): Appointment
{
    return Appointment::factory()->create($appointment + [
        'status' => 'confirmed',
        'blood_drive_id' => BloodDrive::factory()->create($drive + ['drive_date' => $driveDate, 'status' => 'upcoming'])->id,
    ]);
}

test('donors are reminded the day before their drive, once', function () {
    Notification::fake();
    $booking = reminderBookingFor(today()->addDay()->toDateString());

    $this->artisan('appointments:remind')->expectsOutput('Sent 1 reminder(s).')->assertSuccessful();
    $this->artisan('appointments:remind')->expectsOutput('Sent 0 reminder(s).')->assertSuccessful();

    Notification::assertSentToTimes($booking->donor, AppointmentReminder::class, 1);
});

test('only tomorrow, upcoming drives and active bookings are reminded', function () {
    Notification::fake();
    reminderBookingFor(today()->toDateString());
    reminderBookingFor(today()->addDays(2)->toDateString());
    reminderBookingFor(today()->addDay()->toDateString(), ['status' => 'cancelled']);
    reminderBookingFor(today()->addDay()->toDateString(), [], ['status' => 'cancelled']);

    $this->artisan('appointments:remind')->expectsOutput('Sent 0 reminder(s).');

    Notification::assertNothingSent();
});

test('rescheduling to another drive earns a new reminder', function () {
    Notification::fake();
    $booking = reminderBookingFor(today()->addDay()->toDateString());
    $this->artisan('appointments:remind');

    $other = BloodDrive::factory()->create(['drive_date' => today()->addDay()->toDateString(), 'status' => 'upcoming']);
    $booking->update(['blood_drive_id' => $other->id]);
    $this->artisan('appointments:remind')->expectsOutput('Sent 1 reminder(s).');

    Notification::assertSentToTimes($booking->donor, AppointmentReminder::class, 2);
});

test('the reminder reaches the message centre and names the drive', function () {
    $booking = reminderBookingFor(today()->addDay()->toDateString(), [], ['title' => 'Gym Drive', 'location' => 'Gymnasium']);
    $this->artisan('appointments:remind');

    $donor = $booking->donor->refresh();
    expect($donor->notifications)->toHaveCount(1);

    $this->actingAs($donor)->get(route('notifications.index'))
        ->assertSee('Gym Drive')
        ->assertSee('Gymnasium');
});

test('the reminder runs on the daily schedule', function () {
    Artisan::call('schedule:list');

    expect(Artisan::output())->toContain('appointments:remind');
});
