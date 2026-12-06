<?php

use App\Models\BloodRequest;
use App\Models\User;
use App\Notifications\UrgentBloodRequest;
use Illuminate\Support\Facades\Notification;

test('an urgent request goes to the message centre and by email', function () {
    $donor = User::factory()->create();

    expect((new UrgentBloodRequest(BloodRequest::factory()->create()))->via($donor))->toBe(['database', 'mail']);
});

test('the email names the blood type and links to booking but never shows the patient note', function () {
    $donor = User::factory()->create(['name' => 'Ana Reyes']);
    $request = BloodRequest::factory()->create([
        'requested_blood_type' => 'O-',
        'urgency' => 'critical',
        'patient_note' => 'Mr Secret in ward 7',
    ]);

    $mail = (new UrgentBloodRequest($request))->toMail($donor);
    $rendered = (string) $mail->render();

    expect($mail->subject)->toBe('Critical: O- blood needed')
        ->and($rendered)->toContain('Ana Reyes')
        ->and($rendered)->toContain(route('appointments.index'))
        ->and($rendered)->not->toContain('Secret')
        ->and($rendered)->not->toContain('ward 7');
});

test('notifying donors from the admin page sends the email too', function () {
    Notification::fake();
    $donor = User::factory()->create(['blood_type' => 'O+']);
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);

    $this->actingAs(User::factory()->admin()->create())->post(route('admin.requests.notify', $request))->assertRedirect();

    Notification::assertSentTo($donor, UrgentBloodRequest::class, fn ($n, $channels) => in_array('mail', $channels, true));
});
