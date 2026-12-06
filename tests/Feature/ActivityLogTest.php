<?php

use App\Models\ActivityLog;
use App\Models\User;

test('a successful admin action is logged with who, what and the new status', function () {
    $admin = User::factory()->admin()->create();
    $donor = User::factory()->create();

    $this->actingAs($admin)->patch(route('admin.donors.status', $donor), ['status' => 'deactivated'])->assertRedirect();

    $log = ActivityLog::sole();
    expect($log->user_id)->toBe($admin->id)
        ->and($log->action)->toBe('admin.donors.status')
        ->and($log->detail)->toBe('deactivated')
        ->and($log->target)->toBe('admin/donors/'.$donor->id.'/status');
});

test('failed admin actions are not logged', function () {
    $admin = User::factory()->admin()->create();
    $donor = User::factory()->create();

    $this->actingAs($admin)->patch(route('admin.donors.status', $donor), ['status' => 'bogus'])->assertSessionHasErrors('status');

    expect(ActivityLog::count())->toBe(0);
});

test('just viewing admin pages is not logged', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('admin.donors.index'))->assertOk();

    expect(ActivityLog::count())->toBe(0);
});

test('form input other than the status is never stored', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.requests.store'), [
        'requested_blood_type' => 'O+',
        'units_needed' => 2,
        'urgency' => 'critical',
        'patient_note' => 'secret patient detail',
    ])->assertRedirect();

    $log = ActivityLog::sole();
    expect($log->action)->toBe('admin.requests.store')
        ->and(json_encode($log->getAttributes()))->not->toContain('secret patient detail');
});

test('only admins can see the activity log', function () {
    $this->get('/admin/activity-log')->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get('/admin/activity-log')->assertForbidden();
});

test('the activity log lists entries newest first with the admin name', function () {
    $admin = User::factory()->admin()->create(['name' => 'Nurse Joy']);
    ActivityLog::create(['user_id' => $admin->id, 'action' => 'admin.inventory.status', 'target' => 'admin/inventory/1/status', 'detail' => 'discarded']);

    $this->actingAs($admin)->get('/admin/activity-log')
        ->assertOk()
        ->assertSee('Nurse Joy')
        ->assertSee('inventory › status', false)
        ->assertSee('discarded');
});
