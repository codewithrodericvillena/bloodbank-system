<?php

use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function requestPayload(array $overrides = []): array
{
    return array_merge([
        'requested_blood_type' => 'O-',
        'units_needed' => 3,
        'urgency' => 'critical',
        'patient_note' => 'Emergency surgery, Ward 2',
    ], $overrides);
}

test('donors and guests cannot use blood requests', function () {
    $request = BloodRequest::factory()->create();
    $donor = User::factory()->create();

    $this->get('/admin/requests')->assertRedirect('/login');
    $this->actingAs($donor)->get('/admin/requests')->assertForbidden();
    $this->actingAs($donor)->post('/admin/requests', requestPayload())->assertForbidden();
    $this->actingAs($donor)->patch("/admin/requests/{$request->id}/status", ['status' => 'cancelled'])->assertForbidden();

    expect(BloodRequest::count())->toBe(1)->and($request->refresh()->status)->toBe('open');
});

test('an admin can record a request', function () {
    $this->actingAs($this->admin)
        ->post('/admin/requests', requestPayload())
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/requests');

    $request = BloodRequest::first();

    expect($request->requested_blood_type)->toBe('O-')
        ->and($request->units_needed)->toBe(3)
        ->and($request->urgency)->toBe('critical')
        ->and($request->status)->toBe('open')
        ->and($request->requested_by)->toBe($this->admin->id)
        ->and($request->requester->is($this->admin))->toBeTrue();
});

test('request details are validated', function (array $overrides, string $field) {
    $this->actingAs($this->admin)->post('/admin/requests', requestPayload($overrides))->assertSessionHasErrors($field);

    expect(BloodRequest::count())->toBe(0);
})->with([
    'unknown blood type' => [['requested_blood_type' => 'Unknown'], 'requested_blood_type'],
    'no units' => [['units_needed' => 0], 'units_needed'],
    'too many units' => [['units_needed' => 500], 'units_needed'],
    'bad urgency' => [['urgency' => 'whenever'], 'urgency'],
    'note too long' => [['patient_note' => str_repeat('x', 300)], 'patient_note'],
]);

test('the note is optional', function () {
    $this->actingAs($this->admin)->post('/admin/requests', requestPayload(['patient_note' => null]))->assertSessionHasNoErrors();

    expect(BloodRequest::first()->patient_note)->toBeNull();
});

test('open requests come first, then the most urgent', function () {
    $lowOpen = BloodRequest::factory()->create(['urgency' => 'low']);
    $criticalDone = BloodRequest::factory()->create(['urgency' => 'critical', 'status' => 'fulfilled']);
    $criticalOpen = BloodRequest::factory()->create(['urgency' => 'critical']);
    $moderateOpen = BloodRequest::factory()->create(['urgency' => 'moderate']);

    $list = $this->actingAs($this->admin)->get('/admin/requests')->viewData('requests');

    expect($list->pluck('id')->all())->toBe([$criticalOpen->id, $moderateOpen->id, $lowOpen->id, $criticalDone->id]);
});

test('requests can be filtered by status and urgency', function () {
    $open = BloodRequest::factory()->create(['urgency' => 'critical']);
    $done = BloodRequest::factory()->create(['urgency' => 'low', 'status' => 'fulfilled']);

    $ids = fn (string $query) => $this->actingAs($this->admin)->get("/admin/requests?{$query}")->viewData('requests')->pluck('id')->all();

    expect($ids('status=open'))->toBe([$open->id])
        ->and($ids('status=fulfilled'))->toBe([$done->id])
        ->and($ids('urgency=low'))->toBe([$done->id])
        ->and($ids('status=open&urgency=low'))->toBe([]);
});

test('invalid filters are rejected', function (string $query, string $field) {
    $this->actingAs($this->admin)->from('/admin/requests')->get("/admin/requests?{$query}")->assertSessionHasErrors($field);
})->with([
    'status' => ['status=maybe', 'status'],
    'urgency' => ['urgency=asap', 'urgency'],
]);

test('each request shows how many units of its type are in stock', function () {
    BloodUnit::factory()->create(['blood_type' => 'O-', 'units_available' => 2]);
    BloodUnit::factory()->create(['blood_type' => 'O-', 'units_available' => 3]);
    BloodUnit::factory()->create(['blood_type' => 'O-', 'units_available' => 9, 'status' => 'used']);
    BloodRequest::factory()->create(['requested_blood_type' => 'O-']);

    $stock = $this->actingAs($this->admin)->get('/admin/requests')->viewData('stock');

    expect((int) $stock['O-'])->toBe(5)->and($stock->has('A+'))->toBeFalse();
});

test('a request can be fulfilled or cancelled', function (string $next) {
    $request = BloodRequest::factory()->create();

    $this->actingAs($this->admin)->patch("/admin/requests/{$request->id}/status", ['status' => $next])->assertSessionHasNoErrors();

    expect($request->refresh()->status)->toBe($next);
})->with(['fulfilled', 'cancelled']);

test('fulfilled and cancelled requests are final', function (string $final) {
    $request = BloodRequest::factory()->create(['status' => $final]);

    $this->actingAs($this->admin)->patch("/admin/requests/{$request->id}/status", ['status' => 'fulfilled'])->assertSessionHasErrors('status');

    expect($request->refresh()->status)->toBe($final);
})->with(['fulfilled', 'cancelled']);

test('open cannot be set by hand', function () {
    $request = BloodRequest::factory()->create(['status' => 'cancelled']);

    $this->actingAs($this->admin)->patch("/admin/requests/{$request->id}/status", ['status' => 'open'])->assertSessionHasErrors('status');

    expect($request->refresh()->status)->toBe('cancelled');
});

test('only allowed actions are shown, and cancelling asks first', function () {
    $open = BloodRequest::factory()->create();
    $final = BloodRequest::factory()->create(['status' => 'fulfilled']);

    $response = $this->actingAs($this->admin)->get('/admin/requests');
    $html = $response->getContent();

    expect($html)->toContain("/admin/requests/{$open->id}/status")
        ->not->toContain("/admin/requests/{$final->id}/status")
        ->toContain('data-confirm="Cancel this blood request?"')
        ->not->toContain('confirm(');
});

test('the dashboard counts open and critical requests', function () {
    BloodRequest::factory()->count(2)->create(['urgency' => 'critical']);
    BloodRequest::factory()->create(['urgency' => 'low']);
    BloodRequest::factory()->create(['urgency' => 'critical', 'status' => 'fulfilled']);

    $this->actingAs($this->admin)->get('/admin')->assertSee('3 open')->assertSee('2 critical');
});
