<?php

use App\Models\BloodUnit;
use App\Models\User;
use App\Support\Insights;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

function stockOf(array $levels): Collection
{
    return collect($levels)->map(fn (string $level) => ['units' => 0, 'level' => $level]);
}

test('the fact of the day is stable within a day and rotates through every fact', function () {
    $day = Carbon::parse('2026-12-06');

    expect(Insights::dailyFact($day))->toBe(Insights::dailyFact($day->copy()->setTime(18, 0)));

    $seen = collect(range(0, 4))->map(fn (int $i) => Insights::dailyFact($day->copy()->addDays($i)))->unique();
    expect($seen)->toHaveCount(count(Insights::IMPACT_FACTS));
});

test('critical stock is reported first, sorted, with the right grammar', function () {
    $one = Insights::stock(stockOf(['O-' => 'critical', 'A+' => 'low', 'B+' => 'sufficient']));
    $two = Insights::stock(stockOf(['O-' => 'critical', 'AB+' => 'critical']));

    expect($one['tone'])->toBe('critical')
        ->and($one['headline'])->toBe('Critical stock: O- needs urgent replenishment.')
        ->and($two['headline'])->toBe('Critical stock: AB+, O- need urgent replenishment.');
});

test('low stock is a warning and healthy stock is good', function () {
    $low = Insights::stock(stockOf(['A+' => 'low', 'B-' => 'low', 'O+' => 'moderate']));
    $good = Insights::stock(stockOf(['A+' => 'moderate', 'O+' => 'sufficient']));

    expect($low['tone'])->toBe('warning')
        ->and($low['headline'])->toBe('Running low: A+, B-.')
        ->and($good['tone'])->toBe('good');
});

test('the admin dashboard shows the stock insight', function () {
    BloodUnit::factory()->create(['blood_type' => 'AB-', 'units_available' => 40, 'status' => 'available']);

    // Every other type is at 0 units, so they are all critical.
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Critical stock:')
        ->assertDontSee('AB-, ', false);
});

test('the donor dashboard shows the fact of the day', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Did you know?')
        ->assertSee(e(Insights::dailyFact()), false);
});
