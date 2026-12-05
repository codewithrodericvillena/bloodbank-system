<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function drivePayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Campus Blood Drive',
        'drive_date' => now()->addDays(10)->format('Y-m-d'),
        'start_time' => '08:00',
        'end_time' => '12:00',
        'location' => 'Gymnasium',
        'slots_available' => 40,
        'description' => 'Bring a valid ID.',
    ], $overrides);
}

test('donors cannot manage blood drives', function () {
    $donor = User::factory()->create();
    $drive = BloodDrive::factory()->create();

    $this->actingAs($donor)->get('/admin/drives')->assertForbidden();
    $this->actingAs($donor)->post('/admin/drives', drivePayload())->assertForbidden();
    $this->actingAs($donor)->patch("/admin/drives/{$drive->id}/status", ['status' => 'cancelled'])->assertForbidden();
});

test('admins can list blood drives, open ones first', function () {
    $cancelled = BloodDrive::factory()->create(['title' => 'Old Cancelled Drive', 'status' => 'cancelled', 'drive_date' => now()->addDay()]);
    $upcoming = BloodDrive::factory()->create(['title' => 'Later Upcoming Drive', 'drive_date' => now()->addDays(30)]);

    $drives = $this->actingAs($this->admin)->get('/admin/drives')->assertOk()->viewData('drives');

    expect($drives->pluck('id')->all())->toBe([$upcoming->id, $cancelled->id]);
});

test('admins can create a blood drive', function () {
    $this->actingAs($this->admin)
        ->post('/admin/drives', drivePayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/drives');

    $drive = BloodDrive::first();

    expect($drive->title)->toBe('Campus Blood Drive')
        ->and($drive->status)->toBe('upcoming')
        ->and($drive->slots_available)->toBe(40)
        ->and($drive->created_by)->toBe($this->admin->id)
        ->and($drive->timeRange())->toBe('8:00 AM – 12:00 PM');
});

test('drive details are validated', function (array $overrides, string $field) {
    $this->actingAs($this->admin)
        ->post('/admin/drives', drivePayload($overrides))
        ->assertSessionHasErrors($field);

    expect(BloodDrive::count())->toBe(0);
})->with([
    'missing title' => [['title' => ''], 'title'],
    'date in the past' => [['drive_date' => now()->subDay()->format('Y-m-d')], 'drive_date'],
    'end before start' => [['start_time' => '12:00', 'end_time' => '08:00'], 'end_time'],
    'end equals start' => [['start_time' => '09:00', 'end_time' => '09:00'], 'end_time'],
    'bad time format' => [['start_time' => '8am'], 'start_time'],
    'zero slots' => [['slots_available' => 0], 'slots_available'],
    'too many slots' => [['slots_available' => 5000], 'slots_available'],
    'missing location' => [['location' => ''], 'location'],
]);

test('a drive today is allowed', function () {
    $this->actingAs($this->admin)
        ->post('/admin/drives', drivePayload(['drive_date' => today()->format('Y-m-d')]))
        ->assertSessionHasNoErrors();

    expect(BloodDrive::count())->toBe(1);
});

test('the edit form is pre-filled', function () {
    $drive = BloodDrive::factory()->create(['title' => 'Faculty Blood Drive', 'start_time' => '09:30', 'end_time' => '15:00']);

    $this->actingAs($this->admin)
        ->get("/admin/drives/{$drive->id}/edit")
        ->assertOk()
        ->assertSee('Faculty Blood Drive')
        ->assertSee('value="09:30"', false)
        ->assertSee('value="15:00"', false);
});

test('admins can update an upcoming drive', function () {
    $drive = BloodDrive::factory()->create();

    $this->actingAs($this->admin)
        ->put("/admin/drives/{$drive->id}", drivePayload(['title' => 'Renamed Drive', 'slots_available' => 99]))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/drives');

    expect($drive->refresh()->title)->toBe('Renamed Drive')
        ->and($drive->slots_available)->toBe(99);
});

test('completed and cancelled drives cannot be edited', function (string $final) {
    $drive = BloodDrive::factory()->create(['status' => $final, 'title' => 'Locked Drive']);

    $this->actingAs($this->admin)->get("/admin/drives/{$drive->id}/edit")->assertForbidden();
    $this->actingAs($this->admin)->put("/admin/drives/{$drive->id}", drivePayload(['title' => 'Hacked']))->assertForbidden();

    expect($drive->refresh()->title)->toBe('Locked Drive');
})->with(['completed', 'cancelled']);

test('a drive moves through its allowed statuses', function (string $from, string $to) {
    $drive = BloodDrive::factory()->create(['status' => $from]);

    $this->actingAs($this->admin)
        ->patch("/admin/drives/{$drive->id}/status", ['status' => $to])
        ->assertSessionHasNoErrors();

    expect($drive->refresh()->status)->toBe($to);
})->with([
    ['upcoming', 'ongoing'],
    ['upcoming', 'completed'],
    ['upcoming', 'cancelled'],
    ['ongoing', 'completed'],
    ['ongoing', 'cancelled'],
]);

test('completed and cancelled drives are final', function (string $final, string $to) {
    $drive = BloodDrive::factory()->create(['status' => $final]);

    $this->actingAs($this->admin)
        ->patch("/admin/drives/{$drive->id}/status", ['status' => $to])
        ->assertSessionHasErrors('status');

    expect($drive->refresh()->status)->toBe($final);
})->with([
    ['completed', 'cancelled'],
    ['cancelled', 'ongoing'],
    ['cancelled', 'completed'],
]);

test('upcoming cannot be set by hand', function () {
    $drive = BloodDrive::factory()->create(['status' => 'ongoing']);

    $this->actingAs($this->admin)
        ->patch("/admin/drives/{$drive->id}/status", ['status' => 'upcoming'])
        ->assertSessionHasErrors('status');

    expect($drive->refresh()->status)->toBe('ongoing');
});

test('cancelling a drive asks for confirmation through data-confirm', function () {
    BloodDrive::factory()->create();

    $this->actingAs($this->admin)->get('/admin/drives')
        ->assertSee('data-confirm="Cancel this blood drive?', false)
        ->assertDontSee('confirm(', false);
});

test('the admin dashboard links to the drives', function () {
    BloodDrive::factory()->count(2)->create();

    $this->actingAs($this->admin)->get('/admin')
        ->assertSee('Blood Drives')
        ->assertSee('2 upcoming');
});

// ------------------------------------------- cancelling a drive cancels its bookings

function cancelDrive(User $admin, BloodDrive $drive)
{
    return test()->actingAs($admin)->patch("/admin/drives/{$drive->id}/status", ['status' => 'cancelled']);
}

test('cancelling a drive cancels its active bookings only', function () {
    $drive = BloodDrive::factory()->create();
    $other = BloodDrive::factory()->create();

    $pending = Appointment::factory()->for($drive, 'drive')->create(['status' => 'pending']);
    $confirmed = Appointment::factory()->for($drive, 'drive')->create(['status' => 'confirmed']);
    $completed = Appointment::factory()->for($drive, 'drive')->create(['status' => 'completed']);
    $noShow = Appointment::factory()->for($drive, 'drive')->create(['status' => 'no_show']);
    $elsewhere = Appointment::factory()->for($other, 'drive')->create(['status' => 'pending']);

    cancelDrive($this->admin, $drive)->assertSessionHasNoErrors();

    expect($drive->refresh()->status)->toBe('cancelled')
        ->and($pending->refresh()->status)->toBe('cancelled')
        ->and($confirmed->refresh()->status)->toBe('cancelled')
        ->and($completed->refresh()->status)->toBe('completed')
        ->and($noShow->refresh()->status)->toBe('no_show')
        ->and($elsewhere->refresh()->status)->toBe('pending');
});

test('the admin is told how many bookings were cancelled', function () {
    $drive = BloodDrive::factory()->create();
    Appointment::factory()->for($drive, 'drive')->count(3)->create();

    cancelDrive($this->admin, $drive)->assertSessionHas('status', 'Drive marked as cancelled. 3 bookings were cancelled.');
});

test('the message uses the singular for one booking and stays short for none', function () {
    $one = BloodDrive::factory()->create();
    Appointment::factory()->for($one, 'drive')->create();
    $none = BloodDrive::factory()->create();

    cancelDrive($this->admin, $one)->assertSessionHas('status', 'Drive marked as cancelled. 1 booking was cancelled.');
    cancelDrive($this->admin, $none)->assertSessionHas('status', 'Drive marked as cancelled.');
});

test('starting or completing a drive leaves its bookings alone', function (string $next) {
    $drive = BloodDrive::factory()->create();
    $booking = Appointment::factory()->for($drive, 'drive')->create(['status' => 'confirmed']);

    $this->actingAs($this->admin)->patch("/admin/drives/{$drive->id}/status", ['status' => $next])->assertSessionHasNoErrors();

    expect($booking->refresh()->status)->toBe('confirmed');
})->with(['ongoing', 'completed']);

test('a failure while cancelling bookings leaves the drive untouched', function () {
    $drive = BloodDrive::factory()->create();
    $booking = Appointment::factory()->for($drive, 'drive')->create();

    DB::beforeExecuting(function (string $query) {
        if (preg_match('/^update\s+[`"]?appointments/i', $query)) {
            throw new RuntimeException('boom');
        }
    });

    $this->withoutExceptionHandling();

    expect(fn () => cancelDrive($this->admin, $drive))->toThrow(RuntimeException::class);

    expect($drive->refresh()->status)->toBe('upcoming')
        ->and($booking->refresh()->status)->toBe('pending');
});

test('a donor sees that the booking was cancelled by the clinic', function () {
    $donor = User::factory()->create();
    $drive = BloodDrive::factory()->create(['title' => 'Called Off Drive']);
    Appointment::factory()->for($donor, 'donor')->for($drive, 'drive')->create();

    cancelDrive($this->admin, $drive);

    $this->actingAs($donor)->get('/appointments')
        ->assertSee('Cancelled')
        ->assertSee('This blood drive was cancelled by the clinic.');

    $this->actingAs($donor)->get('/dashboard')->assertDontSee('Called Off Drive');
});

test('the drives page shows how many slots are booked', function () {
    $drive = BloodDrive::factory()->create(['slots_available' => 10]);
    Appointment::factory()->for($drive, 'drive')->count(4)->create();
    Appointment::factory()->for($drive, 'drive')->create(['status' => 'cancelled']);

    $this->actingAs($this->admin)->get('/admin/drives')->assertSee('4 of 10 booked');
});

test('the cancel confirmation warns about booked donors', function () {
    $busy = BloodDrive::factory()->create(['title' => 'Busy Drive']);
    Appointment::factory()->for($busy, 'drive')->count(2)->create();

    $this->actingAs($this->admin)->get('/admin/drives')
        ->assertSee('data-confirm="Cancel this blood drive? 2 booked donors will be cancelled too.', false);
});

test('the cancel confirmation is plain when nobody has booked', function () {
    BloodDrive::factory()->create();

    $this->actingAs($this->admin)->get('/admin/drives')
        ->assertSee('data-confirm="Cancel this blood drive? This cannot be undone."', false);
});
