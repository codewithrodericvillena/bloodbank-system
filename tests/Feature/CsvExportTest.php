<?php

use App\Models\ActivityLog;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\User;

function csvOf($response): string
{
    return $response->streamedContent();
}

test('only admins can use reports', function () {
    $this->get('/admin/reports')->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get('/admin/reports')->assertForbidden();
    $this->actingAs(User::factory()->create())->post('/admin/reports/donors')->assertForbidden();
});

test('the donor export has donors but no admins and no medical data', function () {
    User::factory()->create(['name' => 'Ana Reyes', 'blood_type' => 'O+', 'address' => '12 Secret Street']);
    $admin = User::factory()->admin()->create(['name' => 'Boss Admin']);

    $response = $this->actingAs($admin)->post('/admin/reports/donors')->assertOk();
    $csv = csvOf($response);

    expect($response->headers->get('content-disposition'))->toContain('donors-')
        ->and($csv)->toContain('Name,Email')
        ->and($csv)->toContain('Ana Reyes')
        ->and($csv)->not->toContain('Boss Admin')
        ->and($csv)->not->toContain('Secret Street');
});

test('spreadsheet formulas in names are neutralised', function () {
    User::factory()->create(['name' => '=HYPERLINK("http://evil.example")']);

    $csv = csvOf($this->actingAs(User::factory()->admin()->create())->post('/admin/reports/donors'));

    expect($csv)->toContain("'=HYPERLINK")
        ->and($csv)->not->toMatch('/(^|,)"?=HYPERLINK/m');
});

test('the inventory export lists blood units', function () {
    BloodUnit::factory()->create(['blood_type' => 'AB-', 'status' => 'available']);

    $csv = csvOf($this->actingAs(User::factory()->admin()->create())->post('/admin/reports/inventory'));

    expect($csv)->toContain('"Unit ID","Blood type"')->toContain(',AB-,');
});

test('the donations export lists donations with the donor name', function () {
    $donor = User::factory()->create(['name' => 'Carla Donor']);
    Donation::factory()->create(['donor_id' => $donor->id]);

    $csv = csvOf($this->actingAs(User::factory()->admin()->create())->post('/admin/reports/donations'));

    expect($csv)->toContain('Carla Donor');
});

test('unknown reports are 404 and exports are written to the activity log', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/admin/reports/passwords')->assertNotFound();
    expect(ActivityLog::count())->toBe(0);

    $this->actingAs($admin)->post('/admin/reports/donors')->assertOk();
    expect(ActivityLog::sole()->action)->toBe('admin.reports.export');
});
