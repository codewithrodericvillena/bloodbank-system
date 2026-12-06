<?php

use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('profile page shows the donor details form', function () {
    $user = User::factory()->create(['blood_type' => 'AB-']);

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee('Donor Details')
        ->assertSee('Medical Screening');
});

test('donor details can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile/donor-details', [
            'contact_number' => '0917 765 4321',
            'date_of_birth' => '1998-07-20',
            'gender' => 'Male',
            'blood_type' => 'A-',
            'weight_kg' => '62.5',
            'address' => 'Aparri, Cagayan',
            'on_medication' => '1',
            'medication_details' => 'Metformin',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    expect($user->blood_type)->toBe('A-')
        ->and($user->weight_kg)->toBe('62.50')
        ->and($user->date_of_birth->format('Y-m-d'))->toBe('1998-07-20')
        ->and($user->on_medication)->toBeTrue()
        ->and($user->medication_details)->toBe('Metformin')
        ->and($user->recent_travel)->toBeFalse();
});

test('unchecking a screening box clears its details', function () {
    $user = User::factory()->create([
        'contact_number' => '0917 765 4321',
        'recent_travel' => true,
        'travel_details' => 'Singapore, May 2026',
    ]);

    $this->actingAs($user)
        ->patch('/profile/donor-details', [
            'contact_number' => '0917 765 4321',
            'blood_type' => 'O+',
            'travel_details' => 'Singapore, May 2026',
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->recent_travel)->toBeFalse()
        ->and($user->travel_details)->toBeNull();
});

test('donor details reject invalid values', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->patch('/profile/donor-details', [
            'contact_number' => 'abc',
            'blood_type' => 'Z+',
            'weight_kg' => '5',
        ])
        ->assertSessionHasErrors(['contact_number', 'blood_type', 'weight_kg'])
        ->assertRedirect('/profile');
});

test('role cannot be changed through donor details', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile/donor-details', [
            'contact_number' => '0917 765 4321',
            'blood_type' => 'O+',
            'role' => 'admin',
            'status' => 'deactivated',
        ]);

    $user->refresh();

    expect($user->role)->toBe('donor')
        ->and($user->status)->toBe('active');
});

test('a donor with donation records cannot delete the account and stays logged in', function () {
    $user = User::factory()->create();
    Donation::factory()->create(['donor_id' => $user->id]);

    $this->actingAs($user)
        ->from('/profile')
        ->delete('/profile', ['password' => 'password'])
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertAuthenticatedAs($user);
    expect($user->fresh())->not->toBeNull();
});

test('a donor whose blood unit is on record cannot delete the account', function () {
    $user = User::factory()->create();
    BloodUnit::factory()->create(['donor_id' => $user->id]);

    $this->actingAs($user)
        ->delete('/profile', ['password' => 'password'])
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    expect($user->fresh())->not->toBeNull();
});
