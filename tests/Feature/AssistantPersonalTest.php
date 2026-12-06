<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\User;
use App\Support\Assistant\Assistant;

beforeEach(fn () => $this->travelTo(now()->setDate(2026, 12, 6)->startOfDay()));

function adult(array $attributes = []): User
{
    return User::factory()->create($attributes + ['date_of_birth' => '1999-01-01', 'weight_kg' => 65, 'blood_type' => 'O+']);
}

function driveOn(string $date, array $attributes = []): BloodDrive
{
    return BloodDrive::factory()->create($attributes + ['drive_date' => $date, 'title' => 'Gym Drive', 'location' => 'Gymnasium', 'status' => 'upcoming']);
}

test('personal questions ask guests to log in', function (string $message) {
    $reply = Assistant::reply($message);

    expect($reply['answer'])->toContain('once you are logged in')
        ->and($reply['action'])->toBe(['label' => 'Log in', 'url' => route('login')]);
})->with(['am I eligible to donate', 'when was my last donation', 'do I have an appointment', 'how often can I donate']);

test('eligibility uses the same check as the dashboard', function () {
    $donor = adult();

    $yes = Assistant::reply('am I eligible', $donor);
    expect($yes['answer'])->toBe($donor->eligibility()->reason)
        ->and($yes['action']['url'])->toBe(route('appointments.index'));

    $blocked = adult(['is_pregnant' => true]);
    $no = Assistant::reply('am I eligible', $blocked);
    expect($no['answer'])->toContain('pregnant')
        ->and($no['action']['url'])->toBe(route('profile.edit'));
});

test('drive eligibility checks the day of the drive, not today', function () {
    $recent = adult();
    $recent->forceFill(['last_donation_date' => '2026-11-01'])->save(); // 35 days ago: not eligible today

    driveOn('2027-02-01'); // 92 days after the last donation: eligible then
    expect(Assistant::reply('can I donate at the next blood drive', $recent)['answer'])
        ->toStartWith('Yes! The next blood drive is "Gym Drive" on February 1, 2027');

    BloodDrive::query()->delete();
    driveOn('2026-12-20'); // only 49 days after
    expect(Assistant::reply('can I donate at the next blood drive', $recent)['answer'])
        ->toContain("won't be able to donate at this specific drive");
});

test('with no drive scheduled the assistant says so', function () {
    expect(Assistant::reply('when is the next blood drive')['answer'])->toContain('no upcoming blood drive')
        ->and(Assistant::reply('can I donate at the next blood drive', adult())['answer'])->toContain('no upcoming blood drive');
});

test('the next drive is announced to everyone', function () {
    driveOn('2026-12-20', ['start_time' => '08:00', 'end_time' => '12:00']);
    driveOn('2027-03-01', ['title' => 'Later Drive']);

    $reply = Assistant::reply('when is the next blood drive');

    expect($reply['answer'])->toContain('"Gym Drive" on December 20, 2026')->toContain('Gymnasium')->not->toContain('Later Drive')
        ->and($reply['action']['url'])->toBe(route('appointments.index'));
});

test('personal record: blood type, donation count and last donation', function () {
    $donor = adult(['blood_type' => 'A+']);
    expect(Assistant::reply('what is my blood type', $donor)['answer'])->toContain('**A+**')->toContain('A+, AB+');

    $unknown = adult(['blood_type' => 'Unknown']);
    expect(Assistant::reply('what is my blood type', $unknown)['answer'])->toContain('recorded as Unknown');

    expect(Assistant::reply('how many times have i donated', adult())['answer'])->toContain('do not have any completed donations');

    $veteran = adult();
    Donation::factory()->count(2)->create(['donor_id' => $veteran->id]);
    $veteran->forceFill(['last_donation_date' => '2026-11-26'])->save();
    expect(Assistant::reply('how many times have i donated', $veteran)['answer'])
        ->toContain('**2** blood donation(s)')->toContain('November 26, 2026')->toContain('10 days ago');
});

test('my appointment shows the next active booking, ignoring cancelled and past ones', function () {
    $donor = adult();
    Appointment::factory()->create(['donor_id' => $donor->id, 'status' => 'cancelled', 'blood_drive_id' => driveOn('2026-12-10', ['title' => 'Cancelled Drive'])->id]);
    Appointment::factory()->create(['donor_id' => $donor->id, 'status' => 'confirmed', 'blood_drive_id' => driveOn('2026-12-30', ['title' => 'Far Drive'])->id]);
    Appointment::factory()->create(['donor_id' => $donor->id, 'status' => 'confirmed', 'blood_drive_id' => driveOn('2026-12-15', ['title' => 'Near Drive'])->id]);

    $answer = Assistant::reply('do i have an appointment', $donor)['answer'];

    expect($answer)->toContain('**Near Drive**')->toContain('December 15, 2026')->toContain('**confirmed**')
        ->and($answer)->not->toContain('Far Drive')->not->toContain('Cancelled Drive');
});

test('without a booking the assistant suggests the next drive', function () {
    driveOn('2026-12-20');

    expect(Assistant::reply('do i have an appointment', adult())['answer'])->toContain('do not have any upcoming appointments')->toContain('Gym Drive');
});

test('frequency counts down from the last donation', function () {
    $waiting = adult();
    $waiting->forceFill(['last_donation_date' => '2026-11-06'])->save(); // 30 days ago
    $ready = adult();
    $ready->forceFill(['last_donation_date' => '2026-08-01'])->save();

    expect(Assistant::reply('how often can i donate', $waiting)['answer'])->toContain('30 days ago')->toContain('60 days remaining')->toContain('February 4, 2027')
        ->and(Assistant::reply('how often can i donate', $ready)['answer'])->toContain('ready to donate again')
        ->and(Assistant::reply('how often can i donate', adult())['answer'])->toBe('Whole blood donors should wait at least 90 days between donations to allow the body to replenish red blood cells.');
});

test('blood shortage answers use open requests and low stock', function () {
    expect(Assistant::reply('is there a blood shortage', adult(['blood_type' => 'A+']))['answer'])->toContain('**A+**'); // every type has 0 units: critical

    foreach (BloodUnit::BLOOD_TYPES as $type) {
        BloodUnit::factory()->create(['blood_type' => $type, 'units_available' => 40, 'status' => 'available']);
    }
    expect(Assistant::reply('is there a blood shortage')['answer'])->toContain('currently stable');

    BloodRequest::factory()->create(['requested_blood_type' => 'B-', 'status' => 'open']);
    expect(Assistant::reply('is there a blood shortage')['answer'])->toContain('**B-**')
        ->and(Assistant::reply('is my blood type needed', adult(['blood_type' => 'B-']))['answer'])->toContain('high demand')
        ->and(Assistant::reply('is my blood type needed', adult(['blood_type' => 'O-']))['answer'])->toContain('high demand'); // O- always is
});
