<?php

use App\Models\BloodRequest;
use App\Models\User;
use App\Notifications\UrgentBloodRequest;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function matchable(string $type, string $name, array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'name' => $name,
        'blood_type' => $type,
        'date_of_birth' => today()->subYears(30)->format('Y-m-d'),
        'weight_kg' => 70,
    ], $overrides));
}

function notifyFor(User $admin, BloodRequest $request)
{
    return test()->actingAs($admin)->post("/admin/requests/{$request->id}/notify");
}

function urgentMessages(User $donor)
{
    return $donor->notifications()->where('type', UrgentBloodRequest::class)->get();
}

test('donors and guests cannot send notifications', function () {
    $request = BloodRequest::factory()->create();
    $donor = matchable('O+', 'Donor');

    $this->post("/admin/requests/{$request->id}/notify")->assertRedirect('/login');
    notifyFor($donor, $request)->assertForbidden();

    expect($donor->notifications)->toHaveCount(0);
});

test('only matched donors are notified', function () {
    $match = matchable('O+', 'Match');
    $other = matchable('B+', 'Wrong Type');
    $tired = matchable('O+', 'Gave Recently');
    $tired->forceFill(['last_donation_date' => today()->subDays(20)])->save();
    $off = matchable('O+', 'Deactivated');
    $off->forceFill(['status' => 'deactivated'])->save();

    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+', 'urgency' => 'critical']);

    notifyFor($this->admin, $request)->assertSessionHasNoErrors();

    expect(urgentMessages($match))->toHaveCount(1)
        ->and($other->notifications)->toHaveCount(0)
        ->and($tired->notifications)->toHaveCount(0)
        ->and($off->notifications)->toHaveCount(0)
        ->and($this->admin->notifications)->toHaveCount(0);
});

test('the notification tells the donor what is needed but never shares patient details', function () {
    $donor = matchable('O+', 'Match');
    $request = BloodRequest::factory()->create([
        'requested_blood_type' => 'O+',
        'units_needed' => 3,
        'urgency' => 'critical',
        'patient_note' => 'Juan Dela Cruz, ICU bed 4',
    ]);

    notifyFor($this->admin, $request);

    $data = urgentMessages($donor)->first()->data;

    expect($data['blood_request_id'])->toBe($request->id)
        ->and($data['requested_blood_type'])->toBe('O+')
        ->and($data['units_needed'])->toBe(3)
        ->and($data['urgency'])->toBe('critical')
        ->and($data['message'])->toBe('Critical: O+ blood is needed (3 units). Can you donate?')
        ->and(json_encode($data))->not->toContain('Juan')->not->toContain('ICU');
});

test('the admin is told how many donors were notified', function () {
    matchable('O+', 'One');
    matchable('O+', 'Two');
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);

    notifyFor($this->admin, $request)
        ->assertRedirect("/admin/requests/{$request->id}/donors")
        ->assertSessionHas('status', 'Notified 2 donors.');
});

test('the message uses the singular for one donor', function () {
    matchable('O+', 'Only One');
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);

    notifyFor($this->admin, $request)->assertSessionHas('status', 'Notified 1 donor.');
});

test('the same donor is never notified twice for one request', function () {
    $donor = matchable('O+', 'Match');
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);

    notifyFor($this->admin, $request);
    notifyFor($this->admin, $request)->assertSessionHas('status', 'Nobody new to notify. 1 donor had already been notified.');

    expect(urgentMessages($donor))->toHaveCount(1);
});

test('a donor who becomes matchable later is notified on the next send', function () {
    $first = matchable('O+', 'First');
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);
    notifyFor($this->admin, $request);

    $late = matchable('O+', 'Late Arrival');

    notifyFor($this->admin, $request)->assertSessionHas('status', 'Notified 1 donor. 1 donor had already been notified.');

    expect(urgentMessages($first))->toHaveCount(1)->and(urgentMessages($late))->toHaveCount(1);
});

test('different requests notify the same donor separately', function () {
    $donor = matchable('O+', 'Match');
    $a = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);
    $b = BloodRequest::factory()->create(['requested_blood_type' => 'A+']);

    notifyFor($this->admin, $a);
    notifyFor($this->admin, $b);

    expect(urgentMessages($donor))->toHaveCount(2);
});

test('nothing happens when nobody matches', function () {
    matchable('B+', 'Wrong Type');
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O-']);

    notifyFor($this->admin, $request)->assertSessionHas('status', 'Nobody new to notify.');

    expect(DB::table('notifications')->count())->toBe(0);
});

test('only open requests can be notified', function (string $status) {
    $donor = matchable('O+', 'Match');
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+', 'status' => $status]);

    notifyFor($this->admin, $request)->assertRedirect('/admin/requests')->assertSessionHasErrors('status');

    expect($donor->notifications)->toHaveCount(0);
})->with(['fulfilled', 'cancelled']);

test('the matching page shows the notify button and who was already notified', function () {
    $notified = matchable('O+', 'Already Told');
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);
    notifyFor($this->admin, $request);
    matchable('O+', 'Not Yet Told');

    $this->actingAs($this->admin)->get("/admin/requests/{$request->id}/donors")
        ->assertSee('Notify these donors (1)')
        ->assertSee('✓ notified');
});

test('the notify button is disabled once everyone has been notified', function () {
    matchable('O+', 'Match');
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);
    notifyFor($this->admin, $request);

    $this->actingAs($this->admin)->get("/admin/requests/{$request->id}/donors")
        ->assertSee('Notify these donors (0)')
        ->assertSee('Every matched donor has already been notified.')
        ->assertSee('disabled', false);
});

test('there is no notify button when nobody matches', function () {
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O-']);

    $this->actingAs($this->admin)->get("/admin/requests/{$request->id}/donors")->assertDontSee('Notify these donors');
});
