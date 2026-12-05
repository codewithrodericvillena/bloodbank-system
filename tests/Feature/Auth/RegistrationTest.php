<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'contact_number' => '0917 123 4567',
        'date_of_birth' => '2000-01-15',
        'gender' => 'Female',
        'blood_type' => 'O+',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertDatabaseHas('users', [
        'email' => 'test@example.com',
        'blood_type' => 'O+',
        'role' => 'donor',
    ]);
});

test('users cannot register themselves as admin', function () {
    $this->post('/register', [
        'name' => 'Sneaky User',
        'email' => 'sneaky@example.com',
        'contact_number' => '0917 123 4567',
        'blood_type' => 'A+',
        'role' => 'admin',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertDatabaseHas('users', ['email' => 'sneaky@example.com', 'role' => 'donor']);
});

test('medical screening answers are saved on registration', function () {
    $this->post('/register', [
        'name' => 'Screened Donor',
        'email' => 'screened@example.com',
        'contact_number' => '0917 123 4567',
        'blood_type' => 'B+',
        'recent_travel' => '1',
        'travel_details' => 'Japan, March 2026',
        'on_medication' => '1',
        'medication_details' => 'Losartan',
        'recent_tattoo_or_piercing' => '1',
        'chronic_conditions' => 'Hypertension',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertDatabaseHas('users', [
        'email' => 'screened@example.com',
        'recent_travel' => true,
        'travel_details' => 'Japan, March 2026',
        'on_medication' => true,
        'medication_details' => 'Losartan',
        'recent_tattoo_or_piercing' => true,
        'is_pregnant' => false,
        'chronic_conditions' => 'Hypertension',
    ]);
});

test('travel and medication details are required when their box is checked', function () {
    $response = $this->post('/register', [
        'name' => 'Missing Details',
        'email' => 'missing@example.com',
        'contact_number' => '0917 123 4567',
        'blood_type' => 'O-',
        'recent_travel' => '1',
        'on_medication' => '1',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasErrors(['travel_details', 'medication_details']);
    $this->assertGuest();
});

test('details are not saved when their box is unchecked', function () {
    $this->post('/register', [
        'name' => 'Unchecked Donor',
        'email' => 'unchecked@example.com',
        'contact_number' => '0917 123 4567',
        'blood_type' => 'AB+',
        'travel_details' => 'Typed but box not checked',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertDatabaseHas('users', [
        'email' => 'unchecked@example.com',
        'recent_travel' => false,
        'travel_details' => null,
    ]);
});
