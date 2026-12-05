<?php

use App\Models\BloodRequest;
use App\Models\User;
use App\Notifications\UrgentBloodRequest;

function donorWithMessage(array $request = []): User
{
    $donor = User::factory()->create();
    $donor->notify(new UrgentBloodRequest(BloodRequest::factory()->create($request + [
        'urgency' => 'critical',
        'requested_blood_type' => 'O+',
        'units_needed' => 1, // pinned: the factory's random units would make the wording vary
    ])));

    return $donor;
}

test('guests are sent to the login page and admins are blocked', function () {
    $this->get('/notifications')->assertRedirect('/login');
    $this->actingAs(User::factory()->admin()->create())->get('/notifications')->assertForbidden();
});

test('a donor sees their messages with a call to action', function () {
    $donor = donorWithMessage();

    $this->actingAs($donor)->get('/notifications')
        ->assertOk()
        ->assertSee('Critical: O+ blood is needed (1 unit)', false)
        ->assertSee('Book a donation')
        ->assertSee(route('appointments.index'));
});

test('an empty inbox says so', function () {
    $this->actingAs(User::factory()->create())->get('/notifications')->assertSee('No messages yet');
});

test('donors only see their own messages', function () {
    $mine = donorWithMessage(['requested_blood_type' => 'A-']);
    donorWithMessage(['requested_blood_type' => 'B-']);

    $list = $this->actingAs($mine)->get('/notifications')->viewData('notifications');

    expect($list)->toHaveCount(1)->and($list->first()->data['requested_blood_type'])->toBe('A-');
});

test('messages are listed newest first', function () {
    $donor = User::factory()->create();
    $old = BloodRequest::factory()->create(['requested_blood_type' => 'A+']);
    $new = BloodRequest::factory()->create(['requested_blood_type' => 'B+']);

    $this->travelTo(now()->subHour());
    $donor->notify(new UrgentBloodRequest($old));
    $this->travelBack();
    $donor->notify(new UrgentBloodRequest($new));

    $list = $this->actingAs($donor)->get('/notifications')->viewData('notifications');

    expect($list->pluck('data.requested_blood_type')->all())->toBe(['B+', 'A+']);
});

test('the menu shows an unread count for donors', function () {
    $donor = donorWithMessage();
    $donor->notify(new UrgentBloodRequest(BloodRequest::factory()->create()));

    $html = $this->actingAs($donor)->get('/profile')->getContent();

    expect($html)->toContain('Messages')
        ->and($html)->toMatch('/>\s*2\s*<\/span>/');
});

test('the menu shows no badge when everything is read', function () {
    $donor = donorWithMessage();
    $donor->unreadNotifications->markAsRead();

    $html = $this->actingAs($donor)->get('/profile')->getContent();

    expect($html)->toContain('Messages')->not->toContain('bg-red-600 px-1.5');
});

test('admins do not get a messages link', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/profile')->assertDontSee(route('notifications.index'));
});

test('a message can be marked as read', function () {
    $donor = donorWithMessage();
    $notification = $donor->notifications()->first();

    expect($notification->read_at)->toBeNull();

    $this->actingAs($donor)->patch("/notifications/{$notification->id}/read")->assertRedirect();

    expect($notification->refresh()->read_at)->not->toBeNull()
        ->and($donor->unreadNotifications()->count())->toBe(0);
});

test('all messages can be marked as read at once', function () {
    $donor = donorWithMessage();
    $donor->notify(new UrgentBloodRequest(BloodRequest::factory()->create()));

    $this->actingAs($donor)->patch('/notifications/read-all')->assertSessionHas('status', 'All messages marked as read.');

    expect($donor->unreadNotifications()->count())->toBe(0)->and($donor->notifications()->count())->toBe(2);
});

test('the mark all link only appears while something is unread', function () {
    $donor = donorWithMessage();

    $this->actingAs($donor)->get('/notifications')->assertSee('Mark all as read');

    $donor->unreadNotifications->markAsRead();

    $this->actingAs($donor->refresh())->get('/notifications')->assertDontSee('Mark all as read');
});

test('a donor cannot read or mark somebody elses message', function () {
    $victim = donorWithMessage();
    $attacker = User::factory()->create();
    $notification = $victim->notifications()->first();

    $this->actingAs($attacker)->patch("/notifications/{$notification->id}/read")->assertNotFound();

    expect($notification->refresh()->read_at)->toBeNull();
});

test('admins cannot use the read actions', function () {
    $donor = donorWithMessage();
    $notification = $donor->notifications()->first();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->patch("/notifications/{$notification->id}/read")->assertForbidden();
    $this->actingAs($admin)->patch('/notifications/read-all')->assertForbidden();
});

test('unread messages are highlighted and read ones are not', function () {
    $donor = donorWithMessage();
    $donor->notify(new UrgentBloodRequest(BloodRequest::factory()->create()));
    $donor->notifications()->first()->markAsRead();

    $html = $this->actingAs($donor)->get('/notifications')->getContent();

    expect(substr_count($html, 'border-l-4 border-red-500'))->toBe(1);
});
