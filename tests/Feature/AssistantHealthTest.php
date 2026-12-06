<?php

use App\Models\User;
use App\Support\Assistant\Assistant;

function donorWith(array $attributes = []): User
{
    return User::factory()->create($attributes + ['blood_type' => 'O+', 'recent_travel' => false, 'recent_tattoo_or_piercing' => false, 'is_pregnant' => false, 'on_medication' => false, 'chronic_conditions' => null]);
}

test('two blood types are compared', function (string $message, string $expected) {
    expect(Assistant::reply($message)['answer'])->toBe($expected);
})->with([
    ['can O+ give to A-', 'O+ cannot donate to a A- recipient.'],
    ['can O- give to AB+', 'O- can donate to a AB+ recipient.'],
    ['can A negative receive from O positive', 'A- cannot donate to a O+ recipient.'], // follows order of mention, like the original engine
]);

test('one blood type lists who it can give to', function () {
    expect(Assistant::reply('who can AB- donate to')['answer'])->toBe('AB- can donate to: AB-, AB+.');
});

test('one blood type is compared with the donors own type', function () {
    $answer = Assistant::reply('is A+ compatible with me', donorWith(['blood_type' => 'O+']))['answer'];

    expect($answer)->toBe('Your recorded blood type is O+. You can donate to A+ donors. You cannot receive from A+ donors.');
});

test('no blood type mentioned uses the own type or asks for two types', function () {
    $own = Assistant::reply('what is my blood type compatible with', donorWith(['blood_type' => 'B-']))['answer'];
    $none = Assistant::reply('compatible blood types?');

    expect($own)->toStartWith('Your recorded blood type is B-. You can donate to: B-, B+, AB-, AB+.')
        ->and($none['answer'])->toContain('Tell me the two blood types')
        ->and($none['action']['url'])->toBe(route('profile.edit'));
});

test('tattoo, travel and pregnancy answers follow the profile flags', function () {
    $flagged = donorWith(['recent_tattoo_or_piercing' => true, 'recent_travel' => true, 'is_pregnant' => true]);
    $clear = donorWith();

    expect(Assistant::reply('I got a tattoo', $flagged)['answer'])->toContain('currently has this flagged')
        ->and(Assistant::reply('I got a tattoo', $clear)['answer'])->toContain("doesn't have this flagged")
        ->and(Assistant::reply('I got a tattoo')['answer'])->toContain('check with clinic staff')
        ->and(Assistant::reply('I travelled abroad', $flagged)['answer'])->toContain('clear it in person')
        ->and(Assistant::reply('I am pregnant', $flagged)['answer'])->toContain('currently has this flagged')
        ->and(Assistant::reply('I am pregnant', $clear)['answer'])->toContain("doesn't have this flagged")
        ->and(Assistant::reply('I am pregnant')['answer'])->not->toContain('profile')
        ->and(Assistant::reply('I am pregnant')['answer'])->toContain('breastfeeding');
});

test('illness and health condition answers mention the profile when relevant', function () {
    expect(Assistant::reply('I have a fever', donorWith(['on_medication' => true]))['answer'])->toContain('Your profile shows')
        ->and(Assistant::reply('I have a fever', donorWith())['answer'])->toContain('Mention any medication')
        ->and(Assistant::reply('I have anemia', donorWith(['chronic_conditions' => 'Asthma']))['answer'])->toContain('(Asthma)')
        ->and(Assistant::reply('I have anemia')['answer'])->toContain('mention it to clinic staff');
});

test('navigation questions point to the right page', function (string $message, string $route) {
    expect(Assistant::reply($message)['action']['url'])->toBe(route($route));
})->with([
    ['how do i book', 'appointments.index'],
    ['how to change profile', 'profile.edit'],
    ['how to schedule', 'appointments.index'],
]);

test('clinic location and hours point to the contact page without inventing an address', function () {
    $reply = Assistant::reply('what time does the clinic open');

    expect($reply['intent'])->toBe('location_hours')
        ->and($reply['action']['url'])->toBe(route('contact.create'))
        ->and($reply['answer'])->toContain('Contact page');
});
