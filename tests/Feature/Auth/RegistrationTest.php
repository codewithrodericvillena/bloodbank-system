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
