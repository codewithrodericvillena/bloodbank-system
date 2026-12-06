<?php

use App\Models\ActivityLog;
use App\Models\BloodUnit;
use App\Models\Setting;
use App\Models\User;

function saveLimits(array $limits = []): array
{
    return $limits + ['stock_critical' => 5, 'stock_low' => 15, 'stock_moderate' => 25];
}

test('only admins can open or change settings', function () {
    $this->get('/admin/settings')->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get('/admin/settings')->assertForbidden();
    $this->actingAs(User::factory()->create())->put('/admin/settings', saveLimits())->assertForbidden();
});

test('the defaults are the original 5 / 15 / 25 limits', function () {
    expect(Setting::stockThresholds())->toBe(['stock_critical' => 5, 'stock_low' => 15, 'stock_moderate' => 25])
        ->and(BloodUnit::stockLevel(5))->toBe('critical')
        ->and(BloodUnit::stockLevel(26))->toBe('sufficient');

    $this->actingAs(User::factory()->admin()->create())->get('/admin/settings')->assertOk()->assertSee('Stock levels');
});

test('an admin can change the limits and the stock levels follow', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put('/admin/settings', saveLimits(['stock_critical' => 10, 'stock_low' => 30, 'stock_moderate' => 60]))
        ->assertRedirect(route('admin.settings.edit'));

    expect(BloodUnit::stockLevel(10))->toBe('critical')
        ->and(BloodUnit::stockLevel(11))->toBe('low')
        ->and(BloodUnit::stockLevel(60))->toBe('moderate')
        ->and(BloodUnit::stockLevel(61))->toBe('sufficient');

    BloodUnit::factory()->create(['blood_type' => 'O+', 'units_available' => 12, 'status' => 'available']);
    expect(BloodUnit::stockSummary()['O+']['level'])->toBe('low');
});

test('saving twice updates the same rows', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put('/admin/settings', saveLimits(['stock_critical' => 1]));
    $this->actingAs($admin)->put('/admin/settings', saveLimits(['stock_critical' => 2]));

    expect(Setting::count())->toBe(3)
        ->and(Setting::stockThresholds()['stock_critical'])->toBe(2);
});

test('limits must increase and be whole numbers', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put('/admin/settings', saveLimits(['stock_critical' => 20]))->assertSessionHasErrors('stock_low');
    $this->actingAs($admin)->put('/admin/settings', saveLimits(['stock_moderate' => 15]))->assertSessionHasErrors('stock_moderate');
    $this->actingAs($admin)->put('/admin/settings', saveLimits(['stock_critical' => -1]))->assertSessionHasErrors('stock_critical');
    $this->actingAs($admin)->put('/admin/settings', saveLimits(['stock_low' => 'abc']))->assertSessionHasErrors('stock_low');

    expect(Setting::count())->toBe(0);
});

test('changing settings is written to the activity log', function () {
    $this->actingAs(User::factory()->admin()->create())->put('/admin/settings', saveLimits());

    expect(ActivityLog::sole()->action)->toBe('admin.settings.update');
});
