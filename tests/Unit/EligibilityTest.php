<?php

use App\Models\User;
use App\Support\Eligibility;
use Illuminate\Support\Carbon;
use Tests\TestCase;

uses(TestCase::class);

const TODAY = '2026-08-24';

function donor(array $overrides = []): User
{
    return User::factory()->make(array_merge([
        'date_of_birth' => Carbon::parse(TODAY)->subYears(25)->format('Y-m-d'),
        'weight_kg' => 65,
        'last_donation_date' => null,
        'is_pregnant' => false,
        'recent_tattoo_or_piercing' => false,
        'recent_travel' => false,
        'on_medication' => false,
        'chronic_conditions' => null,
    ], $overrides));
}

function check(User $donor): Eligibility
{
    return Eligibility::check($donor, Carbon::parse(TODAY));
}

function bornYearsAgo(int $years, int $plusDays = 0): string
{
    return Carbon::parse(TODAY)->subYears($years)->subDays($plusDays)->format('Y-m-d');
}

test('a healthy adult is eligible', function () {
    $result = check(donor());

    expect($result->eligible)->toBeTrue()
        ->and($result->notes)->toBe([])
        ->and($result->nextEligibleDate)->toBeNull();
});

test('a missing birth date means unknown', function () {
    $result = check(donor(['date_of_birth' => null]));

    expect($result->eligible)->toBeNull()
        ->and($result->reason)->toContain('date of birth');
});

test('age limits are 18 to 65 inclusive', function () {
    // Turns 18 today -> eligible. One day short of 18 -> not.
    expect(check(donor(['date_of_birth' => bornYearsAgo(18)]))->eligible)->toBeTrue();

    $almost18 = check(donor(['date_of_birth' => Carbon::parse(TODAY)->subYears(18)->addDay()->format('Y-m-d')]));
    expect($almost18->eligible)->toBeFalse()
        ->and($almost18->reason)->toContain('at least 18 years old');

    // 65 years and 200 days old is still age 65 -> eligible. Age 66 -> clearance needed.
    expect(check(donor(['date_of_birth' => bornYearsAgo(65, 200)]))->eligible)->toBeTrue();

    $over = check(donor(['date_of_birth' => bornYearsAgo(66)]));
    expect($over->eligible)->toBeFalse()
        ->and($over->reason)->toContain('medical clearance');
});

test('weight must be at least 50 kg', function () {
    expect(check(donor(['weight_kg' => 49.9]))->eligible)->toBeFalse()
        ->and(check(donor(['weight_kg' => 49.9]))->reason)->toContain('50 kg')
        ->and(check(donor(['weight_kg' => 50]))->eligible)->toBeTrue();
});

test('an unknown weight does not block eligibility', function () {
    expect(check(donor(['weight_kg' => null]))->eligible)->toBeTrue();
});

test('donors need 90 days between donations', function () {
    $recent = check(donor(['last_donation_date' => Carbon::parse(TODAY)->subDays(89)]));

    expect($recent->eligible)->toBeFalse()
        ->and($recent->nextEligibleDate->format('Y-m-d'))->toBe('2026-08-25')
        ->and($recent->reason)->toContain('August 25, 2026');

    $exactly = check(donor(['last_donation_date' => Carbon::parse(TODAY)->subDays(90)]));
    expect($exactly->eligible)->toBeTrue();
});

test('pregnancy, a recent tattoo and recent travel block donating', function (string $flag, string $text) {
    $result = check(donor([$flag => true]));

    expect($result->eligible)->toBeFalse()
        ->and($result->reason)->toContain($text);
})->with([
    ['is_pregnant', 'pregnant'],
    ['recent_tattoo_or_piercing', 'tattoo or piercing'],
    ['recent_travel', 'travel'],
]);

test('medication and chronic conditions only add advice', function () {
    $result = check(donor(['on_medication' => true, 'chronic_conditions' => 'Hypertension']));

    expect($result->eligible)->toBeTrue()
        ->and($result->notes)->toHaveCount(2)
        ->and($result->notes[0])->toContain('medication')
        ->and($result->notes[1])->toContain('chronic condition');
});

test('the first failing rule wins: age comes before screening answers', function () {
    $result = check(donor(['date_of_birth' => bornYearsAgo(16), 'is_pregnant' => true]));

    expect($result->reason)->toContain('at least 18 years old');
});

test('checking does not change the donor or the date that was passed in', function () {
    $today = Carbon::parse(TODAY)->setTime(15, 30);
    $donor = donor(['last_donation_date' => Carbon::parse(TODAY)->subDays(10)]);
    $lastDonation = $donor->last_donation_date->format('Y-m-d');

    Eligibility::check($donor, $today);

    expect($today->format('H:i'))->toBe('15:30')
        ->and($donor->last_donation_date->format('Y-m-d'))->toBe($lastDonation);
});

test('the user model exposes eligibility', function () {
    expect(donor()->eligibility())->toBeInstanceOf(Eligibility::class);
});

test('days until eligible counts down to the next donation date', function () {
    $result = check(donor(['last_donation_date' => Carbon::parse(TODAY)->subDays(67)]));

    expect($result->daysUntilEligible(Carbon::parse(TODAY)))->toBe(23);
});

test('days until eligible is null when there is no waiting period', function () {
    expect(check(donor())->daysUntilEligible(Carbon::parse(TODAY)))->toBeNull();
});
