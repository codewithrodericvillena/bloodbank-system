<?php

use App\Models\BloodUnit;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('donors cannot open the inventory', function () {
    $this->actingAs(User::factory()->create())->get('/admin/inventory')->assertForbidden();
});

test('stock levels follow the 5 / 15 / 25 thresholds', function () {
    expect(BloodUnit::stockLevel(0))->toBe('critical')
        ->and(BloodUnit::stockLevel(5))->toBe('critical')
        ->and(BloodUnit::stockLevel(6))->toBe('low')
        ->and(BloodUnit::stockLevel(15))->toBe('low')
        ->and(BloodUnit::stockLevel(16))->toBe('moderate')
        ->and(BloodUnit::stockLevel(25))->toBe('moderate')
        ->and(BloodUnit::stockLevel(26))->toBe('sufficient');
});

test('stock counts only available units, per blood type', function () {
    BloodUnit::factory()->create(['blood_type' => 'O+', 'units_available' => 4]);
    BloodUnit::factory()->create(['blood_type' => 'O+', 'units_available' => 3]);
    BloodUnit::factory()->create(['blood_type' => 'O+', 'units_available' => 9, 'status' => 'used']);
    BloodUnit::factory()->create(['blood_type' => 'A-', 'units_available' => 20]);

    $stock = $this->actingAs($this->admin)->get('/admin/inventory')->assertOk()->viewData('stock');

    expect($stock['O+'])->toBe(['units' => 7, 'level' => 'low'])
        ->and($stock['A-'])->toBe(['units' => 20, 'level' => 'moderate'])
        ->and($stock['AB+'])->toBe(['units' => 0, 'level' => 'critical']);
});

test('the units list can be filtered by type and status', function () {
    $bPositive = BloodUnit::factory()->create(['blood_type' => 'B+']);
    $discarded = BloodUnit::factory()->create(['blood_type' => 'AB-', 'status' => 'discarded']);

    // Look at the units themselves: donor names also appear in the "Add unit" dropdown.
    $byType = $this->actingAs($this->admin)->get('/admin/inventory?blood_type=B%2B')->viewData('units');
    expect($byType->pluck('id')->all())->toBe([$bPositive->id]);

    $byStatus = $this->actingAs($this->admin)->get('/admin/inventory?status=discarded')->viewData('units');
    expect($byStatus->pluck('id')->all())->toBe([$discarded->id]);
});

test('the add unit panel opens again after a validation error', function () {
    $this->actingAs($this->admin)
        ->from('/admin/inventory')
        ->post('/admin/inventory', ['units_available' => 99]);

    $this->get('/admin/inventory')->assertSee('p-6" open>', false)->assertDontSee('@open', false);
});

test('the add unit panel is closed when there are no errors', function () {
    $this->actingAs($this->admin)->get('/admin/inventory')->assertDontSee('p-6" open>', false);
});

test('admins can add a blood unit and the expiry date is set automatically', function () {
    $donor = User::factory()->create(['blood_type' => 'O-']);

    $this->actingAs($this->admin)
        ->post('/admin/inventory', [
            'donor_id' => $donor->id,
            'blood_type' => 'O-',
            'units_available' => 2,
            'collection_date' => '2026-12-01',
            'notes' => 'Campus drive',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/inventory');

    $unit = BloodUnit::first();

    expect($unit->donor_id)->toBe($donor->id)
        ->and($unit->units_available)->toBe(2)
        ->and($unit->status)->toBe('available')
        ->and($unit->expiration_date->format('Y-m-d'))->toBe('2027-01-12');
});

test('a unit must match the blood type of its donor', function () {
    $donor = User::factory()->create(['blood_type' => 'A+']);

    $this->actingAs($this->admin)
        ->post('/admin/inventory', [
            'donor_id' => $donor->id,
            'blood_type' => 'B-',
            'units_available' => 1,
            'collection_date' => '2026-12-01',
        ])
        ->assertSessionHasErrors('blood_type');

    expect(BloodUnit::count())->toBe(0);
});

test('a donor with an unknown blood type can give any type', function () {
    $donor = User::factory()->create(['blood_type' => 'Unknown']);

    $this->actingAs($this->admin)
        ->post('/admin/inventory', [
            'donor_id' => $donor->id,
            'blood_type' => 'B-',
            'units_available' => 1,
            'collection_date' => '2026-12-01',
        ])
        ->assertSessionHasNoErrors();

    expect(BloodUnit::count())->toBe(1);
});

test('units cannot be added for deactivated donors or admins', function () {
    $deactivated = User::factory()->create(['blood_type' => 'O+']);
    $deactivated->forceFill(['status' => 'deactivated'])->save();

    $payload = ['blood_type' => 'O+', 'units_available' => 1, 'collection_date' => '2026-12-01'];

    $this->actingAs($this->admin)->post('/admin/inventory', $payload + ['donor_id' => $deactivated->id])
        ->assertSessionHasErrors('donor_id');
    $this->actingAs($this->admin)->post('/admin/inventory', $payload + ['donor_id' => $this->admin->id])
        ->assertSessionHasErrors('donor_id');

    expect(BloodUnit::count())->toBe(0);
});

test('invalid unit details are rejected', function () {
    $donor = User::factory()->create(['blood_type' => 'O+']);

    $this->actingAs($this->admin)
        ->post('/admin/inventory', [
            'donor_id' => $donor->id,
            'blood_type' => 'Unknown',
            'units_available' => 99,
            'collection_date' => now()->addDays(3)->format('Y-m-d'),
        ])
        ->assertSessionHasErrors(['blood_type', 'units_available', 'collection_date']);
});

test('donors cannot add blood units', function () {
    $donor = User::factory()->create(['blood_type' => 'O+']);

    $this->actingAs($donor)
        ->post('/admin/inventory', [
            'donor_id' => $donor->id,
            'blood_type' => 'O+',
            'units_available' => 1,
            'collection_date' => '2026-12-01',
        ])
        ->assertForbidden();

    expect(BloodUnit::count())->toBe(0);
});
