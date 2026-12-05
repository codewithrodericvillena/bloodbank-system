<?php

use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\User;
use App\Support\DonorMatcher;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

function eligibleOf(string $type, string $name, ?int $lastDonatedDaysAgo = null, array $overrides = []): User
{
    $donor = User::factory()->create(array_merge([
        'name' => $name,
        'blood_type' => $type,
        'date_of_birth' => today()->subYears(30)->format('Y-m-d'),
        'weight_kg' => 70,
    ], $overrides));

    if ($lastDonatedDaysAgo !== null) {
        $donor->forceFill(['last_donation_date' => today()->subDays($lastDonatedDaysAgo)])->save();
    }

    return $donor;
}

function matchedNames(BloodRequest $request): array
{
    $matcher = app(DonorMatcher::class);

    return $matcher->rank($matcher->candidates($request))->map(fn ($m) => $m->donor->name)->all();
}

// ---------------------------------------------------------------- who matches

test('only compatible blood types are matched', function () {
    foreach (['O-', 'O+', 'A-', 'A+', 'B+', 'B-', 'AB+', 'AB-'] as $type) {
        eligibleOf($type, "Donor {$type}");
    }
    eligibleOf('Unknown', 'Donor Unknown');

    $request = BloodRequest::factory()->create(['requested_blood_type' => 'A+']);

    expect(matchedNames($request))->toEqualCanonicalizing(['Donor A+', 'Donor A-', 'Donor O+', 'Donor O-']);
});

test('a patient needing O negative matches only O negative donors', function () {
    eligibleOf('O-', 'The Only One');
    eligibleOf('O+', 'Not Me');
    eligibleOf('A-', 'Nor Me');

    expect(matchedNames(BloodRequest::factory()->create(['requested_blood_type' => 'O-'])))->toBe(['The Only One']);
});

test('deactivated donors, admins and other roles are never matched', function () {
    $off = eligibleOf('O+', 'Deactivated Donor');
    $off->forceFill(['status' => 'deactivated'])->save();
    User::factory()->admin()->create(['name' => 'Admin Person', 'blood_type' => 'O+']);
    eligibleOf('O+', 'Active Donor');

    expect(matchedNames(BloodRequest::factory()->create(['requested_blood_type' => 'O+'])))->toBe(['Active Donor']);
});

test('ineligible donors are left out of the matches but listed with their reason', function () {
    eligibleOf('O+', 'Ready Donor');
    eligibleOf('O+', 'Gave Recently', 30);
    eligibleOf('O+', 'Too Light', null, ['weight_kg' => 45]);
    eligibleOf('O+', 'No Birth Date', null, ['date_of_birth' => null]);

    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);
    $matcher = app(DonorMatcher::class);
    $candidates = $matcher->candidates($request);

    expect($candidates)->toHaveCount(4)
        ->and(matchedNames($request))->toBe(['Ready Donor'])
        ->and($candidates->reject->isEligible()->pluck('donor.name')->sort()->values()->all())
        ->toBe(['Gave Recently', 'No Birth Date', 'Too Light']);
});

test('a donor becomes matchable once their 90 days are up', function () {
    eligibleOf('O+', 'Almost There', 89);
    eligibleOf('O+', 'Rested', 90);

    expect(matchedNames(BloodRequest::factory()->create(['requested_blood_type' => 'O+'])))->toBe(['Rested']);
});

test('the matcher can judge eligibility on a future day', function () {
    eligibleOf('O+', 'Gave Recently', 30);
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);
    $matcher = app(DonorMatcher::class);

    expect($matcher->rank($matcher->candidates($request, today()->addDays(61))))->toHaveCount(1);
});

// -------------------------------------------------------------------- ranking

test('the patients own blood type ranks first, universal donors last', function () {
    eligibleOf('O-', 'Universal O-');
    eligibleOf('O+', 'Donor O+');
    eligibleOf('A-', 'Donor A-');
    eligibleOf('A+', 'Same Type A+');

    // A+ patient: own type first; A- and O+ fit 4 types each; O- fits all 8, so it is kept in reserve.
    expect(matchedNames(BloodRequest::factory()->create(['requested_blood_type' => 'A+'])))
        ->toBe(['Same Type A+', 'Donor A-', 'Donor O+', 'Universal O-']);
});

test('among equals, whoever rested longest comes first and never donated beats everyone', function () {
    eligibleOf('O+', 'Gave 200 days ago', 200);
    eligibleOf('O+', 'Gave 100 days ago', 100);
    eligibleOf('O+', 'Never donated');

    expect(matchedNames(BloodRequest::factory()->create(['requested_blood_type' => 'O+'])))
        ->toBe(['Never donated', 'Gave 200 days ago', 'Gave 100 days ago']);
});

test('equal donors are ordered by name so the list is stable', function () {
    eligibleOf('O+', 'Zara');
    eligibleOf('O+', 'Alma');
    eligibleOf('O+', 'Mina');

    expect(matchedNames(BloodRequest::factory()->create(['requested_blood_type' => 'O+'])))->toBe(['Alma', 'Mina', 'Zara']);
});

// ----------------------------------------------------------------------- page

test('donors and guests cannot see the matching page', function () {
    $request = BloodRequest::factory()->create();

    $this->get("/admin/requests/{$request->id}/donors")->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get("/admin/requests/{$request->id}/donors")->assertForbidden();
});

test('the page lists matches with contact details and stock', function () {
    eligibleOf('O+', 'Maria Santos', 120, ['contact_number' => '09171234567']);
    eligibleOf('B+', 'Wrong Type Person');
    BloodUnit::factory()->create(['blood_type' => 'O+', 'units_available' => 2]);
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+', 'units_needed' => 3, 'urgency' => 'critical', 'patient_note' => 'Ward 4']);

    $this->actingAs($this->admin)->get("/admin/requests/{$request->id}/donors")
        ->assertOk()
        ->assertSee('Maria Santos')
        ->assertSee('tel:09171234567', false)
        ->assertSee('120 days ago')
        ->assertSee('same type')
        ->assertSee('Ward 4')
        ->assertDontSee('Wrong Type Person');
});

test('the page says when nobody can give today and lists why', function () {
    eligibleOf('O+', 'Gave Recently', 20);
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);

    $this->actingAs($this->admin)->get("/admin/requests/{$request->id}/donors")
        ->assertSee('No eligible donors match this request right now.')
        ->assertSee('1 compatible donor is not eligible today')
        ->assertSee('Gave Recently')
        ->assertSee('You can donate again on');
});

test('only open requests can be matched', function (string $status) {
    $request = BloodRequest::factory()->create(['status' => $status]);

    $this->actingAs($this->admin)->get("/admin/requests/{$request->id}/donors")
        ->assertRedirect('/admin/requests')
        ->assertSessionHasErrors('status');
})->with(['fulfilled', 'cancelled']);

test('the requests list offers Find donors only for open requests', function () {
    $open = BloodRequest::factory()->create();
    $done = BloodRequest::factory()->create(['status' => 'fulfilled']);

    $html = $this->actingAs($this->admin)->get('/admin/requests')->getContent();

    expect($html)->toContain("/admin/requests/{$open->id}/donors")
        ->not->toContain("/admin/requests/{$done->id}/donors");
});

test('each match links to logging a donation for that donor', function () {
    $donor = eligibleOf('O+', 'Ready Donor');
    $request = BloodRequest::factory()->create(['requested_blood_type' => 'O+']);

    $this->actingAs($this->admin)->get("/admin/requests/{$request->id}/donors")
        ->assertSee("/admin/donations/create?donor={$donor->id}", false);
});
