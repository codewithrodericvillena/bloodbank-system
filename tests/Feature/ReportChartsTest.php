<?php

use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\User;

test('the stock chart has one bar per blood type with available units', function () {
    BloodUnit::factory()->create(['blood_type' => 'O+', 'units_available' => 3, 'status' => 'available']);
    BloodUnit::factory()->create(['blood_type' => 'O+', 'units_available' => 5, 'status' => 'discarded']);

    $chart = $this->actingAs(User::factory()->admin()->create())->get('/admin/reports')->assertOk()->viewData('stockChart');
    $values = $chart['values']->all();
    $labels = $chart['labels']->all();

    expect($labels)->toHaveCount(8)
        ->and($values[array_search('O+', $labels, true)])->toBe(3);
});

test('the donations chart covers the last 12 months with zeros for empty months', function () {
    $this->travelTo(now()->setDate(2026, 12, 6));
    $donor = User::factory()->create();
    Donation::factory()->count(2)->create(['donor_id' => $donor->id, 'donation_date' => '2026-12-01']);
    Donation::factory()->create(['donor_id' => $donor->id, 'donation_date' => '2026-10-15']);
    Donation::factory()->create(['donor_id' => $donor->id, 'donation_date' => '2025-01-15']); // too old

    $chart = $this->actingAs(User::factory()->admin()->create())->get('/admin/reports')->viewData('donationChart');
    $byMonth = $chart['labels']->combine($chart['values'])->all();

    expect($chart['labels'])->toHaveCount(12)
        ->and($byMonth['2026-12'])->toBe(2)
        ->and($byMonth['2026-11'])->toBe(0)
        ->and($byMonth['2026-10'])->toBe(1)
        ->and($byMonth['2026-01'])->toBe(0)
        ->and(array_sum($byMonth))->toBe(3);
});

test('the reports page renders the chart canvases', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/admin/reports')
        ->assertSee('data-chart', false)
        ->assertSee('Donations per month');
});
