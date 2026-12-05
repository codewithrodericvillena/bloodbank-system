<?php

use App\Models\BloodUnit;
use App\Models\User;
use Illuminate\Database\QueryException;

test('a blood unit belongs to the donor who gave it', function () {
    $donor = User::factory()->create();
    $unit = BloodUnit::factory()->for($donor, 'donor')->create(['blood_type' => 'O-']);

    expect($unit->donor->is($donor))->toBeTrue()
        ->and($donor->bloodUnits)->toHaveCount(1)
        ->and($donor->bloodUnits->first()->blood_type)->toBe('O-');
});

test('a new blood unit is available by default', function () {
    $unit = BloodUnit::factory()->create();

    expect($unit->status)->toBe('available')
        ->and($unit->units_available)->toBe(1)
        ->and($unit->collection_date->diffInDays($unit->expiration_date))
        ->toEqual(BloodUnit::SHELF_LIFE_DAYS);
});

test('a unit cannot exist without a real donor', function () {
    BloodUnit::create([
        'donor_id' => 9999,
        'blood_type' => 'A+',
        'collection_date' => '2026-12-01',
        'expiration_date' => '2027-01-12',
    ]);
})->throws(QueryException::class);

test('a donor with blood units on record cannot be deleted', function () {
    $donor = User::factory()->create();
    BloodUnit::factory()->for($donor, 'donor')->create();

    $donor->delete();
})->throws(QueryException::class);

test('a donor without blood units can still be deleted', function () {
    $donor = User::factory()->create();

    $donor->delete();

    expect(User::find($donor->id))->toBeNull();
});

test('only known blood types are accepted', function () {
    BloodUnit::factory()->create(['blood_type' => 'Unknown']);
})->throws(QueryException::class);
