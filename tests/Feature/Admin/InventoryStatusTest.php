<?php

use App\Models\BloodUnit;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function setStatus(string $status, BloodUnit $unit)
{
    return test()->actingAs(test()->admin)->patch("/admin/inventory/{$unit->id}/status", ['status' => $status]);
}

test('an available unit can be reserved, released, used or discarded', function (string $from, string $to) {
    $unit = BloodUnit::factory()->create(['status' => $from]);

    setStatus($to, $unit)->assertSessionHasNoErrors();

    expect($unit->refresh()->status)->toBe($to);
})->with([
    ['available', 'reserved'],
    ['available', 'used'],
    ['available', 'discarded'],
    ['reserved', 'available'],
    ['reserved', 'used'],
    ['reserved', 'discarded'],
]);

test('used, expired and discarded units are final', function (string $final) {
    $unit = BloodUnit::factory()->create(['status' => $final]);

    setStatus('available', $unit)->assertSessionHasErrors('status');

    expect($unit->refresh()->status)->toBe($final);
})->with(['used', 'expired', 'discarded']);

test('the system-only expired status cannot be set by hand', function () {
    $unit = BloodUnit::factory()->create();

    setStatus('expired', $unit)->assertSessionHasErrors('status');

    expect($unit->refresh()->status)->toBe('available');
});

test('a unit past its expiration date can only be discarded', function () {
    $unit = BloodUnit::factory()->create([
        'collection_date' => now()->subDays(50),
        'expiration_date' => now()->subDays(8),
    ]);

    expect($unit->allowedStatuses())->toBe(['discarded']);

    setStatus('used', $unit)->assertSessionHasErrors('status');
    setStatus('discarded', $unit)->assertSessionHasNoErrors();

    expect($unit->refresh()->status)->toBe('discarded');
});

test('a unit that expires today can still be used', function () {
    $unit = BloodUnit::factory()->create(['expiration_date' => today()]);

    setStatus('used', $unit)->assertSessionHasNoErrors();

    expect($unit->refresh()->status)->toBe('used');
});

test('donors cannot change a unit status', function () {
    $unit = BloodUnit::factory()->create();

    $this->actingAs(User::factory()->create())
        ->patch("/admin/inventory/{$unit->id}/status", ['status' => 'used'])
        ->assertForbidden();

    expect($unit->refresh()->status)->toBe('available');
});

test('expired units no longer count as available stock', function () {
    BloodUnit::factory()->create(['blood_type' => 'O+', 'units_available' => 3]);
    BloodUnit::factory()->create([
        'blood_type' => 'O+',
        'units_available' => 5,
        'collection_date' => now()->subDays(60),
        'expiration_date' => now()->subDays(18),
    ]);

    $stock = $this->actingAs($this->admin)->get('/admin/inventory')->viewData('stock');

    expect($stock['O+']['units'])->toBe(3);
});

test('the blood:expire command expires available and reserved units past their date', function () {
    $past = ['collection_date' => now()->subDays(60), 'expiration_date' => now()->subDays(18)];

    $available = BloodUnit::factory()->create($past + ['status' => 'available']);
    $reserved = BloodUnit::factory()->create($past + ['status' => 'reserved']);
    $used = BloodUnit::factory()->create($past + ['status' => 'used']);
    $fresh = BloodUnit::factory()->create();
    $today = BloodUnit::factory()->create(['expiration_date' => today()]);

    $this->artisan('blood:expire')->expectsOutput('Expired 2 blood unit(s).')->assertSuccessful();

    expect($available->refresh()->status)->toBe('expired')
        ->and($reserved->refresh()->status)->toBe('expired')
        ->and($used->refresh()->status)->toBe('used')
        ->and($fresh->refresh()->status)->toBe('available')
        ->and($today->refresh()->status)->toBe('available');
});

test('blood:expire is scheduled to run daily', function () {
    $commands = collect(app(Schedule::class)->events())->pluck('command')->implode(' ');

    expect($commands)->toContain('blood:expire');
});

test('only allowed actions are shown as buttons', function () {
    $final = BloodUnit::factory()->create(['status' => 'used']);
    $open = BloodUnit::factory()->create(['status' => 'available']);

    $this->actingAs($this->admin)->get('/admin/inventory')
        ->assertOk()
        ->assertDontSee("/admin/inventory/{$final->id}/status", false)
        ->assertSee("/admin/inventory/{$open->id}/status", false);
});

test('reserved units about to expire show a warning too', function () {
    BloodUnit::factory()->create(['status' => 'reserved', 'expiration_date' => today()->addDays(3)]);

    $this->actingAs($this->admin)->get('/admin/inventory')->assertSee('3 days left');
});

test('a unit expiring today says so', function () {
    BloodUnit::factory()->create(['expiration_date' => today()]);

    $this->actingAs($this->admin)->get('/admin/inventory')
        ->assertSee('expires today')
        ->assertDontSee('0 days left');
});

test('an expired reserved unit is flagged as expired', function () {
    BloodUnit::factory()->create([
        'status' => 'reserved',
        'collection_date' => now()->subDays(60),
        'expiration_date' => now()->subDays(18),
    ]);

    $this->actingAs($this->admin)->get('/admin/inventory')->assertSee('(expired)', false);
});

test('the empty message cell is valid html', function () {
    $this->actingAs($this->admin)->get('/admin/inventory')
        ->assertSee('colspan="7" class=', false)
        ->assertDontSee('colspan="7"class', false);
});

test('discarding a unit asks for confirmation through data-confirm', function () {
    BloodUnit::factory()->create();

    $this->actingAs($this->admin)->get('/admin/inventory')
        ->assertSee('data-confirm="Discard this blood unit?', false)
        ->assertDontSee('confirm(', false);
});
