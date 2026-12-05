<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function healthy(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'date_of_birth' => today()->subYears(30)->format('Y-m-d'),
        'weight_kg' => 70,
        'blood_type' => 'O+',
    ], $overrides));
}

function donationPayload(User $donor, array $overrides = []): array
{
    return array_merge([
        'donor_id' => $donor->id,
        'donation_date' => today()->format('Y-m-d'),
        'volume_ml' => 450,
        'blood_type' => $donor->blood_type === 'Unknown' ? 'O+' : $donor->blood_type,
        'notes' => 'All good',
    ], $overrides);
}

function logIt(User $admin, array $payload)
{
    return test()->actingAs($admin)->post('/admin/donations', $payload);
}

function bookedOn(User $donor, string $status = 'confirmed', ?BloodDrive $drive = null): Appointment
{
    return Appointment::factory()
        ->for($donor, 'donor')
        ->for($drive ?? BloodDrive::factory()->create(['drive_date' => today()]), 'drive')
        ->create(['status' => $status]);
}

function nothingWasSaved(): void
{
    expect(Donation::count())->toBe(0)->and(BloodUnit::count())->toBe(0);
}

// ----------------------------------------------------------------- access

test('guests and donors cannot log donations', function () {
    $donor = healthy();

    $this->get('/admin/donations/create')->assertRedirect('/login');
    $this->post('/admin/donations', donationPayload($donor))->assertRedirect('/login');

    $this->actingAs($donor)->get('/admin/donations/create')->assertForbidden();
    logIt($donor, donationPayload($donor))->assertForbidden();

    nothingWasSaved();
});

// ------------------------------------------------------------------- form

test('the form opens for a booking and shows the donor and drive', function () {
    $donor = healthy(['name' => 'Maria Santos']);
    $appointment = bookedOn($donor, 'confirmed', BloodDrive::factory()->create(['title' => 'Campus Drive', 'drive_date' => today()]));

    $this->actingAs($this->admin)->get("/admin/donations/create?appointment={$appointment->id}")
        ->assertOk()
        ->assertSee('Maria Santos')
        ->assertSee('Campus Drive')
        ->assertSee('name="appointment_id"', false);
});

test('the form opens for a walk-in donor and offers a donor list otherwise', function () {
    $donor = healthy(['name' => 'Walk In Donor']);

    $this->actingAs($this->admin)->get("/admin/donations/create?donor={$donor->id}")
        ->assertOk()->assertSee('Walk In Donor')->assertDontSee('name="appointment_id"', false);

    $this->actingAs($this->admin)->get('/admin/donations/create')
        ->assertOk()->assertSee('Donor (walk-in)')->assertSee('Walk In Donor');
});

test('the form refuses bookings that cannot be completed', function (string $status, int $driveOffsetDays) {
    $appointment = bookedOn(healthy(), $status, BloodDrive::factory()->create(['drive_date' => today()->addDays($driveOffsetDays)]));

    $this->actingAs($this->admin)->get("/admin/donations/create?appointment={$appointment->id}")
        ->assertRedirect('/admin/appointments')
        ->assertSessionHasErrors('status');
})->with([
    'completed' => ['completed', 0],
    'cancelled' => ['cancelled', 0],
    'no show' => ['no_show', 0],
    'drive not yet' => ['confirmed', 3],
]);

// ------------------------------------------------------ logging: the happy path

test('logging a donation from a booking does all four things', function () {
    $donor = healthy();
    $appointment = bookedOn($donor);

    logIt($this->admin, donationPayload($donor, ['appointment_id' => $appointment->id]))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/appointments')
        ->assertSessionHas('status');

    $donation = Donation::first();
    $unit = BloodUnit::first();

    // 1. the donation record
    expect($donation->donor_id)->toBe($donor->id)
        ->and($donation->appointment_id)->toBe($appointment->id)
        ->and($donation->volume_ml)->toBe(450)
        ->and($donation->notes)->toBe('All good')
        // 2. the blood unit, linked back to the donation
        ->and($donation->blood_unit_id)->toBe($unit->id)
        ->and($unit->donor_id)->toBe($donor->id)
        ->and($unit->blood_type)->toBe('O+')
        ->and($unit->units_available)->toBe(1)
        ->and($unit->status)->toBe('available')
        ->and($unit->expiration_date->format('Y-m-d'))->toBe(today()->addDays(42)->format('Y-m-d'))
        // 3. the donor's last donation date
        ->and($donor->refresh()->last_donation_date->format('Y-m-d'))->toBe(today()->format('Y-m-d'))
        // 4. the booking
        ->and($appointment->refresh()->status)->toBe('completed');
});

test('the donor sees it in their history and the stock goes up', function () {
    $donor = healthy();
    logIt($this->admin, donationPayload($donor, ['appointment_id' => bookedOn($donor)->id]));

    $this->actingAs($donor)->get('/history')->assertSee('450 ml')->assertSee('All good');

    $stock = $this->actingAs($this->admin)->get('/admin/inventory')->viewData('stock');
    expect($stock['O+']['units'])->toBe(1);
});

test('the donor starts the 90 day wait', function () {
    $donor = healthy();
    logIt($this->admin, donationPayload($donor));

    // The date was saved through another object, so reload this one before acting as the donor.
    $this->actingAs($donor->refresh())->get('/dashboard')->assertSee('90 days')->assertSee('until you can donate again');
});

test('a walk-in donation has no appointment', function () {
    $donor = healthy();

    logIt($this->admin, donationPayload($donor))
        ->assertRedirect("/admin/donors/{$donor->id}")
        ->assertSessionHas('status');

    expect(Donation::first()->appointment_id)->toBeNull()->and(Donation::count())->toBe(1);
});

test('an unknown blood type is saved to the donor profile', function () {
    $donor = healthy(['blood_type' => 'Unknown']);

    logIt($this->admin, donationPayload($donor, ['blood_type' => 'B-']))->assertSessionHasNoErrors();

    expect($donor->refresh()->blood_type)->toBe('B-')->and(BloodUnit::first()->blood_type)->toBe('B-');
});

test('a donor without a birth date can still have blood recorded', function () {
    $donor = healthy(['date_of_birth' => null]);

    logIt($this->admin, donationPayload($donor))->assertSessionHasNoErrors();

    expect(Donation::count())->toBe(1);
});

test('the donation can be dated on or after the drive day, not before', function () {
    $donor = healthy();
    $drive = BloodDrive::factory()->create(['drive_date' => today()->subDays(2)]);

    logIt($this->admin, donationPayload($donor, [
        'appointment_id' => bookedOn($donor, 'confirmed', $drive)->id,
        'donation_date' => today()->subDays(3)->format('Y-m-d'),
    ]))->assertSessionHasErrors(['donation' => 'The donation cannot be dated before the blood drive.']);

    nothingWasSaved();

    logIt($this->admin, donationPayload($donor, [
        'appointment_id' => Appointment::first()->id,
        'donation_date' => today()->subDay()->format('Y-m-d'),
    ]))->assertSessionHasNoErrors();

    expect(Donation::count())->toBe(1);
});

// ----------------------------------------------------------- logging: refusals

test('a unit must match the donor blood type', function () {
    $donor = healthy(['blood_type' => 'A+']);

    logIt($this->admin, donationPayload($donor, ['blood_type' => 'B-']))
        ->assertSessionHasErrors(['donation' => "This donor's blood type is A+."]);

    nothingWasSaved();
});

test('a donor who gave blood recently is refused', function () {
    $donor = healthy();
    $donor->forceFill(['last_donation_date' => today()->subDays(30)])->save();

    logIt($this->admin, donationPayload($donor))->assertSessionHasErrors('donation');

    nothingWasSaved();
    expect($donor->refresh()->last_donation_date->format('Y-m-d'))->toBe(today()->subDays(30)->format('Y-m-d'));
});

test('ineligible donors are refused', function (array $profile, string $text) {
    $donor = healthy($profile);

    logIt($this->admin, donationPayload($donor))->assertSessionHasErrors('donation');

    expect(session('errors')->first('donation'))->toContain($text);
    nothingWasSaved();
})->with([
    'underweight' => [['weight_kg' => 45], '50 kg'],
    'pregnant' => [['is_pregnant' => true], 'pregnant'],
    'recent tattoo' => [['recent_tattoo_or_piercing' => true], 'tattoo'],
    'under 18' => [['date_of_birth' => today()->subYears(16)->format('Y-m-d')], '18 years old'],
]);

test('a booking of a different donor is refused', function () {
    $donor = healthy();
    $someoneElsesBooking = bookedOn(healthy());

    logIt($this->admin, donationPayload($donor, ['appointment_id' => $someoneElsesBooking->id]))
        ->assertSessionHasErrors(['donation' => 'This appointment belongs to a different donor.']);

    nothingWasSaved();
});

test('a booking that is not active cannot be completed again', function (string $status) {
    $donor = healthy();
    $appointment = bookedOn($donor, $status);

    logIt($this->admin, donationPayload($donor, ['appointment_id' => $appointment->id]))
        ->assertSessionHasErrors(['donation' => 'This appointment can no longer be completed.']);

    nothingWasSaved();
})->with(['completed', 'cancelled', 'no_show']);

test('pressing the button twice logs the donation only once', function () {
    $donor = healthy();
    $payload = donationPayload($donor, ['appointment_id' => bookedOn($donor)->id]);

    logIt($this->admin, $payload)->assertSessionHasNoErrors();
    logIt($this->admin, $payload)->assertSessionHasErrors('donation');

    expect(Donation::count())->toBe(1)->and(BloodUnit::count())->toBe(1);
});

test('invalid input is rejected', function (array $overrides, string $field) {
    $donor = healthy();

    logIt($this->admin, donationPayload($donor, $overrides))->assertSessionHasErrors($field);

    nothingWasSaved();
})->with([
    'future date' => [['donation_date' => '2999-01-01'], 'donation_date'],
    'volume too small' => [['volume_ml' => 100], 'volume_ml'],
    'volume too large' => [['volume_ml' => 900], 'volume_ml'],
    'unknown unit type' => [['blood_type' => 'Unknown'], 'blood_type'],
    'no donor' => [['donor_id' => 9999], 'donor_id'],
]);

test('deactivated donors and admins cannot be logged as donors', function () {
    $deactivated = healthy();
    $deactivated->forceFill(['status' => 'deactivated'])->save();

    logIt($this->admin, donationPayload($deactivated))->assertSessionHasErrors('donor_id');
    logIt($this->admin, donationPayload(healthy(), ['donor_id' => $this->admin->id]))->assertSessionHasErrors('donor_id');

    nothingWasSaved();
});

// ------------------------------------------------------------- all or nothing

test('if the last step fails, nothing at all is saved', function () {
    $donor = healthy();
    $appointment = bookedOn($donor);

    // The booking is the LAST thing updated, after the unit, the donation and the donor.
    DB::beforeExecuting(function (string $query) {
        if (preg_match('/^update\s+[`"]?appointments/i', $query)) {
            throw new RuntimeException('boom');
        }
    });

    $this->withoutExceptionHandling();

    expect(fn () => logIt($this->admin, donationPayload($donor, ['appointment_id' => $appointment->id])))
        ->toThrow(RuntimeException::class);

    nothingWasSaved();
    expect($donor->refresh()->last_donation_date)->toBeNull()
        ->and($appointment->refresh()->status)->toBe('confirmed');
});

// ------------------------------------------------------------------ buttons

test('the appointments page offers Log donation only when it can be done', function () {
    $ready = bookedOn(healthy(), 'confirmed');
    $future = bookedOn(healthy(), 'confirmed', BloodDrive::factory()->create(['drive_date' => today()->addDays(5)]));
    $done = bookedOn(healthy(), 'completed');

    $html = $this->actingAs($this->admin)->get('/admin/appointments')->getContent();

    expect($html)->toContain("/admin/donations/create?appointment={$ready->id}")
        ->not->toContain("appointment={$future->id}")
        ->not->toContain("appointment={$done->id}");
});

test('the donor page offers a walk-in donation only for active donors', function () {
    $active = healthy();
    $off = healthy();
    $off->forceFill(['status' => 'deactivated'])->save();

    $this->actingAs($this->admin)->get("/admin/donors/{$active->id}")->assertSee("/admin/donations/create?donor={$active->id}", false);
    $this->actingAs($this->admin)->get("/admin/donors/{$off->id}")->assertDontSee('Log walk-in donation');
});
