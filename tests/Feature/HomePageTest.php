<?php

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\BloodUnit;
use App\Models\User;

test('the home page is public', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Give blood. Save lives.')
        ->assertSee(config('app.name'))
        ->assertSee('Blood stock right now')
        ->assertSee('Who can donate?');
});

test('guests are invited to register or log in', function () {
    $this->get('/')
        ->assertSee(route('register'))
        ->assertSee(route('login'))
        ->assertDontSee('Go to dashboard');
});

test('logged in users get a dashboard link instead', function () {
    $this->actingAs(User::factory()->create())->get('/')
        ->assertOk()
        ->assertSee('Go to dashboard')
        ->assertSee(route('appointments.index'))
        ->assertDontSee(route('register'))
        ->assertDontSee(route('login'));
});

test('the root route is named home', function () {
    expect(route('home', absolute: false))->toBe('/');
});

// ------------------------------------------------------------------ stock

test('the stock summary lists all eight blood types with their levels', function () {
    BloodUnit::factory()->create(['blood_type' => 'O+', 'units_available' => 20]);
    BloodUnit::factory()->create(['blood_type' => 'A-', 'units_available' => 3]);

    $stock = $this->get('/')->viewData('stock');

    expect($stock->keys()->all())->toBe(BloodUnit::BLOOD_TYPES)
        ->and($stock['O+'])->toBe(['units' => 20, 'level' => 'moderate'])
        ->and($stock['A-'])->toBe(['units' => 3, 'level' => 'critical'])
        ->and($stock['AB+'])->toBe(['units' => 0, 'level' => 'critical']);
});

test('only available, unexpired units count', function () {
    BloodUnit::factory()->create(['blood_type' => 'B+', 'units_available' => 4]);
    BloodUnit::factory()->create(['blood_type' => 'B+', 'units_available' => 9, 'status' => 'used']);
    BloodUnit::factory()->create(['blood_type' => 'B+', 'units_available' => 9, 'status' => 'discarded']);
    BloodUnit::factory()->create([
        'blood_type' => 'B+',
        'units_available' => 9,
        'collection_date' => now()->subDays(60),
        'expiration_date' => now()->subDays(18),
    ]);

    expect($this->get('/')->viewData('stock')['B+']['units'])->toBe(4);
});

test('the page shows the level wording', function () {
    BloodUnit::factory()->create(['blood_type' => 'O-', 'units_available' => 30]);

    $this->get('/')->assertSee('Sufficient')->assertSee('Critical');
});

test('the public page never shows donor or unit details', function () {
    $donor = User::factory()->create(['name' => 'Secret Donor Name', 'email' => 'secret.donor@example.com', 'contact_number' => '09175550000']);
    BloodUnit::factory()->for($donor, 'donor')->create(['notes' => 'Private clinic note', 'blood_type' => 'O+']);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Secret Donor Name')
        ->assertDontSee('secret.donor@example.com')
        ->assertDontSee('09175550000')
        ->assertDontSee('Private clinic note');
});

test('stock summary is the same one the admin inventory uses', function () {
    BloodUnit::factory()->create(['blood_type' => 'AB-', 'units_available' => 7]);

    $admin = User::factory()->admin()->create();

    expect($this->actingAs($admin)->get('/admin/inventory')->viewData('stock')->all())
        ->toBe(BloodUnit::stockSummary()->all());
});

// ------------------------------------------------------------- next drive

test('the next open drive is highlighted with its free slots', function () {
    $drive = BloodDrive::factory()->create(['title' => 'Nearest Drive', 'drive_date' => today()->addDays(3), 'slots_available' => 5, 'location' => 'Main Gym']);
    Appointment::factory()->for($drive, 'drive')->count(2)->create();
    BloodDrive::factory()->create(['title' => 'Later Drive', 'drive_date' => today()->addDays(30)]);

    $this->get('/')
        ->assertSee('Nearest Drive')
        ->assertSee('Main Gym')
        ->assertSee('3 slots left')
        ->assertDontSee('Later Drive');
});

test('a full drive says fully booked', function () {
    $drive = BloodDrive::factory()->create(['slots_available' => 1]);
    Appointment::factory()->for($drive, 'drive')->create();

    $this->get('/')->assertSee('Fully booked');
});

test('cancelled and past drives are never shown', function () {
    BloodDrive::factory()->create(['title' => 'Cancelled Drive', 'status' => 'cancelled']);
    BloodDrive::factory()->create(['title' => 'Past Drive', 'drive_date' => today()->subDay()]);

    $this->get('/')
        ->assertDontSee('Cancelled Drive')
        ->assertDontSee('Past Drive')
        ->assertSee('No blood drives are scheduled right now');
});

test('a drive today is still shown', function () {
    BloodDrive::factory()->create(['title' => 'Today Drive', 'drive_date' => today()]);

    $this->get('/')->assertSee('Today Drive');
});

test('the drive button leads guests to register and donors to booking', function () {
    BloodDrive::factory()->create();

    $this->get('/')->assertSee('Register to book');
    $this->actingAs(User::factory()->create())->get('/')->assertSee('Book a slot');
});

// ---------------------------------------------------------- the rules shown

test('the eligibility rules come from the real Eligibility constants', function () {
    $this->get('/')
        ->assertSee('18–65', false)
        ->assertSee('50 kg')
        ->assertSee('90 days');
});

test('breeze logout still sends people home', function () {
    $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');
});
