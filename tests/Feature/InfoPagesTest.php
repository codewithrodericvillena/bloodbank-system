<?php

use App\Models\User;
use App\Support\Eligibility;

test('the about page is public', function () {
    $this->get('/about')->assertOk()->assertSee('What the system does');
});

test('the donate page is public and shows the live eligibility rules', function () {
    $this->get('/donate')
        ->assertOk()
        ->assertSee('How to donate blood')
        ->assertSee(Eligibility::MIN_WEIGHT_KG.' kg')
        ->assertSee(route('register'));
});

test('logged in users are sent to booking instead of registration', function () {
    $this->actingAs(User::factory()->create())->get('/donate')
        ->assertSee(route('appointments.index'))
        ->assertDontSee(route('register'));
});

test('the public header links to the info pages', function () {
    $this->get('/')->assertSee(route('about'))->assertSee(route('donate'))->assertSee(route('contact.create'));
});
