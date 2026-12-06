<?php

use App\Models\ContactMessage;
use App\Models\User;

function validContact(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ana Reyes',
        'email' => 'ana@example.com',
        'subject' => 'Can I donate after a flu shot?',
        'message' => 'Hello, how long should I wait?',
    ], $overrides);
}

test('anyone can open the contact page', function () {
    $this->get('/contact')->assertOk()->assertSee('Contact us');
});

test('a visitor can send a message', function () {
    $this->post('/contact', validContact())
        ->assertRedirect(route('contact.create'))
        ->assertSessionHas('status');

    $message = ContactMessage::sole();
    expect($message->email)->toBe('ana@example.com')
        ->and($message->isRead())->toBeFalse();
});

test('the form is validated', function () {
    $this->post('/contact', validContact(['email' => 'nope', 'message' => '']))
        ->assertSessionHasErrors(['email', 'message']);

    expect(ContactMessage::count())->toBe(0);
});

test('a filled honeypot looks like success but saves nothing', function () {
    $this->post('/contact', validContact(['website' => 'http://spam.example']))
        ->assertSessionHas('status');

    expect(ContactMessage::count())->toBe(0);
});

test('sending too many messages is throttled', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/contact', validContact())->assertRedirect();
    }

    $this->post('/contact', validContact())->assertStatus(429);
});

test('only admins can see the inbox', function () {
    $message = ContactMessage::factory()->create();

    $this->get('/admin/messages')->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get('/admin/messages')->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('admin.messages.show', $message))->assertForbidden();
});

test('the inbox lists messages and filters unread ones', function () {
    ContactMessage::factory()->create(['subject' => 'Unread one']);
    ContactMessage::factory()->read()->create(['subject' => 'Already read']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/admin/messages')->assertSee('Unread one')->assertSee('Already read');
    $this->actingAs($admin)->get('/admin/messages?filter=unread')->assertSee('Unread one')->assertDontSee('Already read');
});

test('opening a message marks it read and it can be marked unread again', function () {
    $message = ContactMessage::factory()->create(['message' => 'Please call me']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.messages.show', $message))->assertOk()->assertSee('Please call me');
    expect($message->fresh()->isRead())->toBeTrue();

    $this->actingAs($admin)->patch(route('admin.messages.unread', $message))->assertRedirect();
    expect($message->fresh()->isRead())->toBeFalse();
});

test('message text is escaped', function () {
    $message = ContactMessage::factory()->create(['message' => '<script>alert(1)</script>']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.messages.show', $message))
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('an admin can delete a message', function () {
    $message = ContactMessage::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('admin.messages.destroy', $message))
        ->assertRedirect(route('admin.messages.index'));

    expect(ContactMessage::count())->toBe(0);
});
