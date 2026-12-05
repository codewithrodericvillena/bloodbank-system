<?php

use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Clinic Admin']);
});

test('donors cannot see the donor directory', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/donors')
        ->assertForbidden();
});

test('admins see donors but not other admins', function () {
    User::factory()->create(['name' => 'Juan Dela Cruz']);

    $this->actingAs($this->admin)
        ->get('/admin/donors')
        ->assertOk()
        ->assertSee('Juan Dela Cruz')
        ->assertDontSee('Clinic Admin</td>', false);
});

test('donors can be searched by name, email or contact number', function () {
    User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria@example.com']);
    User::factory()->create(['name' => 'Pedro Reyes', 'email' => 'pedro@example.com', 'contact_number' => '09170001111']);

    $this->actingAs($this->admin)->get('/admin/donors?search=maria')
        ->assertSee('Maria Santos')->assertDontSee('Pedro Reyes');

    $this->actingAs($this->admin)->get('/admin/donors?search=09170001111')
        ->assertSee('Pedro Reyes')->assertDontSee('Maria Santos');
});

test('donors can be filtered by blood type', function () {
    User::factory()->create(['name' => 'O Negative Donor', 'blood_type' => 'O-']);
    User::factory()->create(['name' => 'AB Positive Donor', 'blood_type' => 'AB+']);

    $this->actingAs($this->admin)->get('/admin/donors?blood_type=O-')
        ->assertSee('O Negative Donor')
        ->assertDontSee('AB Positive Donor');
});

test('an invalid blood type filter is rejected', function () {
    $this->actingAs($this->admin)
        ->from('/admin/donors')
        ->get('/admin/donors?blood_type=Z%2B')
        ->assertSessionHasErrors('blood_type');
});

test('the donor list is paginated', function () {
    User::factory()->count(20)->create();

    $response = $this->actingAs($this->admin)->get('/admin/donors');

    expect($response->viewData('donors')->count())->toBe(15)
        ->and($response->viewData('donors')->total())->toBe(20);
});
