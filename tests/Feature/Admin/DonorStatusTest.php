<?php

use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('admins can view a donor profile', function () {
    $donor = User::factory()->create([
        'name' => 'Ana Lim',
        'on_medication' => true,
        'medication_details' => 'Losartan',
    ]);

    $this->actingAs($this->admin)
        ->get("/admin/donors/{$donor->id}")
        ->assertOk()
        ->assertSee('Ana Lim')
        ->assertSee('Losartan');
});

test('admin accounts are not shown as donors', function () {
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($this->admin)->get("/admin/donors/{$otherAdmin->id}")->assertNotFound();
});

test('donors cannot view other donor profiles', function () {
    $donor = User::factory()->create();

    $this->actingAs(User::factory()->create())->get("/admin/donors/{$donor->id}")->assertForbidden();
});

test('admins can deactivate and reactivate a donor', function () {
    $donor = User::factory()->create();

    $this->actingAs($this->admin)
        ->patch("/admin/donors/{$donor->id}/status", ['status' => 'deactivated'])
        ->assertRedirect("/admin/donors/{$donor->id}");
    expect($donor->refresh()->isActive())->toBeFalse();

    $this->actingAs($this->admin)
        ->patch("/admin/donors/{$donor->id}/status", ['status' => 'active']);
    expect($donor->refresh()->isActive())->toBeTrue();
});

test('admin accounts cannot be deactivated from the donor page', function () {
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($this->admin)
        ->patch("/admin/donors/{$otherAdmin->id}/status", ['status' => 'deactivated'])
        ->assertNotFound();

    expect($otherAdmin->refresh()->isActive())->toBeTrue();
});

test('an invalid status is rejected', function () {
    $donor = User::factory()->create();

    $this->actingAs($this->admin)
        ->patch("/admin/donors/{$donor->id}/status", ['status' => 'banned'])
        ->assertSessionHasErrors('status');
});

test('deactivated donors cannot log in', function () {
    $donor = User::factory()->create(['email' => 'off@example.com']);
    $donor->forceFill(['status' => 'deactivated'])->save();

    $this->post('/login', ['email' => 'off@example.com', 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a donor deactivated while logged in is logged out on the next page', function () {
    $donor = User::factory()->create();

    $this->actingAs($donor)->get('/dashboard')->assertOk();

    $donor->forceFill(['status' => 'deactivated'])->save();

    $this->get('/dashboard')->assertRedirect('/login');
    $this->assertGuest();
});

test('destructive buttons use data-confirm instead of inline javascript', function () {
    $donor = User::factory()->create();

    $this->actingAs($this->admin)
        ->get("/admin/donors/{$donor->id}")
        ->assertSee('data-confirm="Deactivate this donor?', false)
        ->assertDontSee('confirm(', false);
});
