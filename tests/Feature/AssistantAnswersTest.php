<?php

use App\Models\User;
use App\Support\Assistant\Assistant;
use App\Support\Eligibility;

test('an empty message asks for a question', function () {
    expect(Assistant::reply('   '))->toMatchArray(['intent' => 'empty'])
        ->and(Assistant::reply('')['answer'])->toBe('Please type a question so I can help you.');
});

test('the greeting uses the first name when the donor is known', function () {
    $named = Assistant::reply('hello', User::factory()->make(['name' => 'Ana Maria Reyes']));
    $guest = Assistant::reply('hello');

    expect($named['intent'])->toBe('greeting')
        ->and($named['answer'])->toStartWith('Hello, Ana. ')
        ->and($guest['answer'])->toStartWith('Hello. ')
        ->and($guest['suggestions'])->toHaveCount(4);
});

test('fixed answers carry suggestions and an action that points at a real page', function () {
    $reply = Assistant::reply('is it free to donate');

    expect($reply['intent'])->toBe('cost')
        ->and($reply['answer'])->toContain('is free')
        ->and($reply['action'])->toBe(['label' => 'Register to Donate', 'url' => route('appointments.index')])
        ->and($reply['suggestions'])->not->toBeEmpty();

    expect(Assistant::reply('can I donate on my period')['intent'])->toBe('menstruation')
        ->and(Assistant::reply('can I donate on my period'))->not->toHaveKey('action');
});

test('every fixed answer is reachable from its own intent', function (string $message, string $intent, string $contains) {
    $reply = Assistant::reply($message);

    expect($reply['intent'])->toBe($intent)
        ->and($reply['answer'])->toContain($contains);
})->with([
    ['what is the donation process', 'donation_process', '4 clear steps'],
    ['I had a tooth extraction', 'dental_procedure', 'tooth extraction'],
    ['how should I prepare', 'preparation', 'full night of sleep'],
    ['does it hurt, I am scared of needles', 'pain_concern', 'quick pinch'],
    ['what should I do after donating', 'after_care', 'bandage'],
    ['nakakataba ba magdonate', 'myths', 'common myth'],
    ['how many lives can I save', 'impact', 'three different patients'],
    ['can I walk in without appointment', 'walk_in', 'walk-in availability'],
    ['can I donate plasma', 'donation_types', 'whole blood'],
    ['I am 17 can I donate with parental consent', 'minor_consent', '18 years old'],
    ['I got my covid vaccine', 'vaccination', 'waiting period'],
    ['who is the universal donor', 'universal_facts', 'universal donor'],
    ['salamat po', 'thanks', 'You are welcome'],
]);

test('lifestyle questions get the answer for what they mention', function (string $message, string $contains) {
    expect(Assistant::reply($message)['answer'])->toContain($contains);
})->with([
    ['can I drink alcohol before donating', 'at least 24 hours'],
    ['can I smoke before donating', 'smoking or vaping'],
    ['can I drink coffee before donating', 'coffee, caffeinated teas'],
    ['do I need to fast', 'do NOT fast'],
    ['how many hours of sleep before donating', '6 to 8 hours'],
]);

test('weight questions give a verdict and use the real eligibility numbers', function () {
    $light = Assistant::reply('is 45 kg enough? what is the minimum weight')['answer'];
    $heavy = Assistant::reply('I weigh 70 kg, what is the weight requirement')['answer'];
    $pounds = Assistant::reply('weight requirement for 100 lbs?')['answer'];
    $rule = Assistant::reply('what is the minimum weight')['answer'];

    expect($light)->toContain('minimum weight of '.Eligibility::MIN_WEIGHT_KG.' kg')->toContain('45 kg')
        ->and($heavy)->toContain('you meet the weight requirement')
        ->and($pounds)->toContain('minimum weight')->toContain('100 lbs') // 100 lbs is about 45 kg
        ->and($rule)->toContain('at least '.Eligibility::MIN_WEIGHT_KG.' kg')
        ->toContain('between '.Eligibility::MIN_AGE.' and '.Eligibility::MAX_AGE);
});

test('anything else falls back to the help message', function () {
    $reply = Assistant::reply('xyzzy plugh');

    expect($reply['intent'])->toBe('general')
        ->and($reply['answer'])->toContain('Could you rephrase your question')
        ->and($reply['suggestions'])->toHaveCount(4);
});
