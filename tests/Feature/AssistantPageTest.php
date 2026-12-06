<?php

use App\Models\User;

test('anyone can open the assistant page', function () {
    $this->get('/assistant')->assertOk()->assertSee('Ask the blood bank')->assertSee('Am I eligible to donate?');
});

test('a question is answered and kept in the conversation', function () {
    $this->post('/assistant', ['message' => 'is it free to donate'])->assertRedirect(route('assistant.show').'#latest');

    $this->get('/assistant')
        ->assertSee('is it free to donate')
        ->assertSee('Donating blood at this clinic is free')
        ->assertSee('Register to Donate')
        ->assertSee('Clear conversation');
});

test('the answer is personal for a logged in donor', function () {
    $donor = User::factory()->create(['name' => 'Ana Reyes']);

    $this->actingAs($donor)->post('/assistant', ['message' => 'hello']);

    $this->actingAs($donor)->get('/assistant')->assertSee('Hello, Ana.');
});

test('bold text is rendered but user input and html are always escaped', function () {
    $this->post('/assistant', ['message' => '<script>alert(1)</script> what is the donation process']);

    $this->get('/assistant')
        ->assertSee('<strong>Registration &amp; Health History</strong>', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});

test('after an answer the chips become that answer\'s follow-up questions', function () {
    $this->get('/assistant')->assertSee('Can O+ give to A-?');

    $this->post('/assistant', ['message' => 'is it free to donate']);

    $this->get('/assistant')->assertSee('How do I prepare?')->assertDontSee('Can O+ give to A-?');
});

test('short follow-ups use the previous answer', function () {
    $this->post('/assistant', ['message' => 'I got a tattoo']);
    $this->post('/assistant', ['message' => 'why?']);

    $this->get('/assistant')->assertSee('medical deferral guidelines');
});

test('a bare why with no earlier answer is just the help text', function () {
    $this->post('/assistant', ['message' => 'why?']);

    $this->get('/assistant')->assertDontSee('medical deferral guidelines')->assertSee('Could you rephrase');
});

test('an empty or too long message is rejected', function () {
    $this->post('/assistant', ['message' => ''])->assertSessionHasErrors('message');
    $this->post('/assistant', ['message' => str_repeat('a', 501)])->assertSessionHasErrors('message');
});

test('the conversation can be cleared and is capped', function () {
    foreach (range(1, 22) as $i) {
        $this->post('/assistant', ['message' => "thanks number {$i}"]);
    }

    $this->get('/assistant')->assertDontSee('thanks number 2<', false)->assertSee('thanks number 22')->assertSee('thanks number 3');

    $this->post('/assistant/clear')->assertRedirect(route('assistant.show'));
    $this->get('/assistant')->assertDontSee('thanks number 22')->assertDontSee('Clear conversation');
});

test('asking too often is throttled', function () {
    foreach (range(1, 30) as $i) {
        $this->post('/assistant', ['message' => 'thanks'])->assertRedirect();
    }

    $this->post('/assistant', ['message' => 'thanks'])->assertStatus(429);
});

test('the public header and donor menu link to the assistant', function () {
    $this->get('/')->assertSee(route('assistant.show'));
    $this->actingAs(User::factory()->create())->get(route('history'))->assertSee(route('assistant.show'));
});
