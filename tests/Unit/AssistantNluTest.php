<?php

use App\Support\Assistant\Nlu;

// Expected values were produced by running the original Python ai_engine/nlu.py on the same messages.
dataset('original intents', [
    ['hello', 'greeting'],
    ['hi there', 'greeting'],
    ['Good morning po', 'greeting'],
    ['kumusta', 'greeting'],
    ['thank you so much', 'thanks'],
    ['salamat po', 'thanks'],
    ['Can I donate blood?', 'eligibility'],
    ['am I eligble to donate', 'eligibility'],
    ['how often can I donate', 'frequency'],
    ['gaano kadalas pwede magdonate', 'frequency'],
    ['what is the minimum weight', 'weight_age_limits'],
    ['ilang taon pwede magdonate', 'weight_age_limits'],
    ['who can O+ give blood to', 'compatibility'],
    ['can A negative receive from O positive', 'compatibility'],
    ['is O- the universal donor', 'compatibility'],
    ['when is the next blood drive', 'blood_drive'],
    ['kailan ang susunod na blood drive', 'blood_drive'],
    ['what happens when i donate', 'donation_process'],
    ['can I drink alcohol before donating', 'lifestyle_diet'],
    ['pwede ba magkape bago magdonate', 'lifestyle_diet'],
    ['can i donate on my period', 'menstruation'],
    ['may regla ako pwede ba', 'menstruation'],
    ['I had a tooth extraction', 'dental_procedure'],
    ['will it hurt, I am scared of needles', 'pain_concern'],
    ['what should I do after donating', 'after_care'],
    ['how do I prepare', 'preparation'],
    ['is it safe', 'safety'],
    ['nakakataba ba magdonate', 'myths'],
    ['how many lives can I save', 'impact'],
    ['can I walk in without appointment', 'walk_in'],
    ['how do i book an appointment', 'navigation_help'],
    ['paano mag appointment', 'navigation_help'],
    ['I have a fever and take antibiotics', 'illness_medication'],
    ['I got a tattoo last month', 'tattoo_piercing'],
    ['I travelled abroad recently', 'travel'],
    ['I am pregnant', 'pregnancy'],
    ['can I donate plasma', 'donation_types'],
    ['I have anemia', 'health_factors'],
    ['I am 17 can I donate with parental consent', 'minor_consent'],
    ['can I donate for my father', 'directed_donation'],
    ['I got my covid vaccine', 'vaccination'],
    ['is donating free', 'general'],
    ['what time does the clinic open', 'location_hours'],
    ['what is my blood type', 'personal_record'],
    ['do I have an appointment', 'my_appointment'],
    ['can I donate at the next blood drive', 'drive_eligibility'],
    ['is there a blood shortage', 'blood_shortage_need'],
    ['xyzzy plugh', 'general'],
    ['', 'general'],
    ['AB+ and O- compatibility', 'compatibility'],
    ['I have diabetes', 'health_factors'],
    ['puyat ako pwede ba', 'lifestyle_diet'],
]);

dataset('original blood types', [
    ['who can O+ give blood to', ['O+']],
    ['can A negative receive from O positive', ['A-', 'O+']],
    ['is O- the universal donor', ['O-']],
    ['AB+ and O- compatibility', ['AB+', 'O-']],
]);

test('it picks the same intent as the original engine', function (string $message, string $intent) {
    expect(Nlu::classify($message)[0])->toBe($intent);
})->with('original intents');

test('it finds the same blood types as the original engine', function (string $message, array $types) {
    expect(Nlu::extractBloodTypes($message))->toBe($types);
})->with('original blood types');

test('every intent has a phrase table and a score', function () {
    [$intent, $scores] = Nlu::classify('how often can I donate');

    expect($intent)->toBe('frequency')
        ->and($scores)->toHaveKeys(['frequency', 'eligibility', 'greeting', 'compatibility'])
        ->and($scores['frequency'])->toBeGreaterThan(0);
});

test('nonsense and empty messages are general', function () {
    expect(Nlu::classify('')[0])->toBe('general')
        ->and(Nlu::classify('qwerty zzz')[0])->toBe('general');
});

test('a single blood type mention nudges toward compatibility', function () {
    expect(Nlu::classify('O-')[0])->toBe('compatibility');
});
