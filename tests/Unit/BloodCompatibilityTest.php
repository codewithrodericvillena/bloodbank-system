<?php

use App\Models\BloodUnit;
use App\Support\BloodCompatibility;

test('O negative is the universal donor', function () {
    expect(BloodCompatibility::recipientsOf('O-'))->toHaveCount(8)
        ->and(BloodCompatibility::recipientsOf('O-'))->toEqualCanonicalizing(BloodUnit::BLOOD_TYPES);
});

test('AB positive is the universal recipient', function () {
    expect(BloodCompatibility::donorTypesFor('AB+'))->toHaveCount(8)
        ->and(BloodCompatibility::donorTypesFor('AB+'))->toEqualCanonicalizing(BloodUnit::BLOOD_TYPES);
});

test('a patient needing O negative can only receive O negative', function () {
    expect(BloodCompatibility::donorTypesFor('O-'))->toBe(['O-']);
});

test('each patient type accepts exactly these donor types', function (string $patient, array $donors) {
    expect(BloodCompatibility::donorTypesFor($patient))->toEqualCanonicalizing($donors);
})->with([
    ['O+', ['O-', 'O+']],
    ['A-', ['O-', 'A-']],
    ['A+', ['O-', 'O+', 'A-', 'A+']],
    ['B-', ['O-', 'B-']],
    ['B+', ['O-', 'O+', 'B-', 'B+']],
    ['AB-', ['O-', 'A-', 'B-', 'AB-']],
]);

test('the patients own type comes first', function (string $type) {
    expect(BloodCompatibility::donorTypesFor($type)[0])->toBe($type);
})->with(BloodUnit::BLOOD_TYPES);

test('the two directions always agree', function () {
    foreach (BloodUnit::BLOOD_TYPES as $donor) {
        foreach (BloodUnit::BLOOD_TYPES as $patient) {
            expect(BloodCompatibility::canDonate($donor, $patient))
                ->toBe(in_array($donor, BloodCompatibility::donorTypesFor($patient), true));
        }
    }
});

test('well known pairs', function (string $donor, string $patient, bool $allowed) {
    expect(BloodCompatibility::canDonate($donor, $patient))->toBe($allowed);
})->with([
    ['O-', 'AB+', true],
    ['AB+', 'O-', false],
    ['A+', 'B+', false],
    ['A-', 'A+', true],
    ['A+', 'A-', false],
    ['B+', 'AB+', true],
    ['O+', 'O-', false],
]);

test('an unknown blood type matches nobody', function () {
    expect(BloodCompatibility::recipientsOf('Unknown'))->toBe([])
        ->and(BloodCompatibility::canDonate('Unknown', 'O+'))->toBeFalse()
        ->and(BloodCompatibility::donorTypesFor('Unknown'))->toBe([]);
});
