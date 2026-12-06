<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\User;

function calendarBooking(User $donor, array $drive = [], array $appointment = []): Appointment
{
    return Appointment::factory()->create($appointment + [
        'donor_id' => $donor->id,
        'status' => 'confirmed',
        'blood_drive_id' => BloodDrive::factory()->create($drive + [
            'title' => 'Campus Drive, Spring',
            'location' => 'Gymnasium',
            'drive_date' => '2027-03-15',
            'start_time' => '08:00',
            'end_time' => '12:00',
            'status' => 'upcoming',
        ])->id,
    ]);
}

test('a donor can download their appointment as an ics event', function () {
    $donor = User::factory()->create();
    $booking = calendarBooking($donor);

    $response = $this->actingAs($donor)->get(route('appointments.calendar', $booking))->assertOk();
    $ics = $response->getContent();

    expect($response->headers->get('content-type'))->toStartWith('text/calendar')
        ->and($response->headers->get('content-disposition'))->toContain('blood-donation-2027-03-15.ics')
        ->and($ics)->toContain("BEGIN:VCALENDAR\r\n")
        ->and($ics)->toContain('DTSTART:20270315T080000')
        ->and($ics)->toContain('DTEND:20270315T120000')
        ->and($ics)->toContain('SUMMARY:Campus Drive\, Spring') // comma escaped
        ->and($ics)->toContain('LOCATION:Gymnasium')
        ->and($ics)->toEndWith("END:VCALENDAR\r\n");
});

test('nobody can download someone else\'s appointment', function () {
    $booking = calendarBooking(User::factory()->create());

    $this->actingAs(User::factory()->create())->get(route('appointments.calendar', $booking))->assertNotFound();
});

test('cancelled appointments cannot be exported', function () {
    $donor = User::factory()->create();
    $booking = calendarBooking($donor, [], ['status' => 'cancelled']);

    $this->actingAs($donor)->get(route('appointments.calendar', $booking))->assertNotFound();
});

test('the appointments page links to the calendar download', function () {
    $donor = User::factory()->create();
    $booking = calendarBooking($donor);

    $this->actingAs($donor)->get(route('appointments.index'))->assertSee(route('appointments.calendar', $booking));
});
