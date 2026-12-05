<?php

use App\Models\BloodDrive;
use App\Models\User;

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
