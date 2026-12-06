<?php

use App\Models\Donation;
use App\Models\User;

test('a donor can open the certificate for their own donation', function () {
    $donor = User::factory()->create(['name' => 'Ana Reyes']);
    $donation = Donation::factory()->create(['donor_id' => $donor->id, 'donation_date' => '2026-03-15', 'volume_ml' => 450]);

    $this->actingAs($donor)->get(route('certificate', $donation))
        ->assertOk()
        ->assertSee('Certificate of Appreciation')
        ->assertSee('Ana Reyes')
        ->assertSee('450 ml')
        ->assertSee('March 15, 2026')
        ->assertSee(sprintf('CERT-%06d', $donation->id));
});

test('nobody can open a certificate that belongs to someone else', function () {
    $donation = Donation::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('certificate', $donation))->assertNotFound();
    $this->actingAs(User::factory()->admin()->create())->get(route('certificate', $donation))->assertNotFound();
});

test('guests are sent to log in', function () {
    $this->get(route('certificate', Donation::factory()->create()))->assertRedirect(route('login'));
});

test('the history page links to each certificate', function () {
    $donor = User::factory()->create();
    $donation = Donation::factory()->create(['donor_id' => $donor->id]);

    $this->actingAs($donor)->get(route('history'))->assertSee(route('certificate', $donation));
});
