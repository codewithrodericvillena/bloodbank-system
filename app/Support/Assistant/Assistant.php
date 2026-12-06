<?php

namespace App\Support\Assistant;

use App\Models\User;
use App\Support\Eligibility;

/**
 * The chat assistant: classifies a message (Nlu) and builds the reply.
 * Port of the original system's ai_engine/assistant.py (handle_chat), in slices.
 *
 * Reply shape: ['answer' => string, 'intent' => string, 'suggestions' => list<string>, 'action' => ['label' => string, 'url' => string]?]
 */
final class Assistant
{
    /** @var array<string, array{answer: string, suggestions: list<string>, action?: array{string, string}}>|null */
    private static ?array $answers = null;

    /**
     * @return array{answer: string, intent: string, suggestions: list<string>, action?: array{label: string, url: string}}
     */
    public static function reply(string $message, ?User $donor = null, ?string $previousIntent = null): array
    {
        $message = trim($message);

        if ($message === '') {
            return ['answer' => __('Please type a question so I can help you.'), 'intent' => 'empty', 'suggestions' => []];
        }

        [$intent] = Nlu::classify($message);

        // Very short follow-ups ("why?", "when?") only make sense after the previous answer.
        if ($intent === 'general' && $previousIntent) {
            $short = trim(mb_strtolower($message), '?!. ');

            if (in_array($short, ['why', 'why not', 'bakit', 'bakit hindi', 'why is that'], true)
                && in_array($previousIntent, ['tattoo_piercing', 'travel', 'pregnancy', 'eligibility', 'illness_medication'], true)) {
                return self::withAction([
                    'answer' => 'These medical deferral guidelines are designed to protect both you and the patient. '
                        .'For example, waiting periods after tattoos, illnesses, or travel ensure zero risk of window-period '
                        .'transmissible infections, while rest intervals and weight minimums ensure your own body replenishes red cells safely.',
                    'intent' => 'follow_up_explanation',
                    'suggestions' => ['When can I donate again?', 'What are clinic operating hours?', 'How do I update my profile?'],
                    'action' => ['Review Health Profile', 'profile.edit'],
                ]);
            }

            if (in_array($short, ['when', 'kailan', 'when can i', 'when is it'], true)) {
                $intent = match (true) {
                    in_array($previousIntent, ['eligibility', 'frequency', 'drive_eligibility'], true) => 'frequency',
                    $previousIntent === 'blood_drive' => 'blood_drive',
                    default => $intent,
                };
            }
        }

        $reply = match ($intent) {
            'greeting' => self::greeting($donor),
            'lifestyle_diet' => self::lifestyle($message),
            'weight_age_limits' => self::weightAndAge($message),
            default => PersonalAnswers::for($intent, $message, $donor),
        } ?? self::fixedAnswer($intent);

        return self::withAction($reply + ['intent' => $intent]);
    }

    /**
     * @return array{answer: string, suggestions: list<string>}
     */
    private static function greeting(?User $donor): array
    {
        $first = $donor ? explode(' ', trim($donor->name))[0] : null;

        return [
            'answer' => 'Hello'.($first ? ', '.$first : '').'. I can help you check your donation eligibility, explain blood type compatibility, or share details about upcoming blood drives. What would you like to know?',
            'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'What is my blood type compatible with?', 'How should I prepare for donation?'],
        ];
    }

    /**
     * Alcohol, smoking, caffeine, fasting or sleep: answer for whatever the message mentions.
     *
     * @return array{answer: string, suggestions: list<string>}
     */
    private static function lifestyle(string $message): array
    {
        $text = mb_strtolower($message);
        $mentions = fn (array $words) => collect($words)->contains(fn (string $word) => str_contains($text, $word));

        $answer = match (true) {
            $mentions(['alcohol', 'beer', 'alak', 'wine', 'liquor']) => 'Avoid drinking alcohol for at least 24 hours prior to blood donation, and refrain from alcohol for at least 8 to 12 hours afterwards. '
                .'Alcohol causes dehydration and expands blood vessels, which significantly increases your risk of dizziness or fainting during donation.',
            $mentions(['smoke', 'smoking', 'vape', 'vaping', 'manigarilyo', 'nicotine']) => 'Avoid smoking or vaping for at least 2 hours before donation, and wait at least 2 to 3 hours after donating. '
                ."Nicotine temporarily elevates your heart rate and blood pressure, while carbon monoxide in smoke reduces your blood's oxygen-carrying capacity.",
            $mentions(['coffee', 'kape', 'caffeine', 'energy drink']) => 'Limit or avoid coffee, caffeinated teas, and energy drinks within 3 to 4 hours before your donation. '
                .'Caffeine is a mild diuretic that can cause slight dehydration and elevate your pulse and blood pressure during screening. Drink extra water instead!',
            $mentions(['fast', 'fasting', 'eat', 'kain', 'gutom']) => 'Please do NOT fast! Unlike certain diagnostic blood tests, blood donation requires stable blood sugar and plenty of fluids. '
                .'Eat a regular, balanced meal (rich in iron and low in fatty foods) 2 to 3 hours before your donation appointment, and drink 2 to 3 extra glasses of water.',
            $mentions(['sleep', 'tulog', 'puyat']) => 'Aim for at least 6 to 8 hours of sound sleep the night before donating blood. '
                .'Being well-rested helps maintain stable blood pressure and significantly lowers the likelihood of feeling lightheaded or fatigued.',
            default => 'For the best donation experience: get 6-8 hours of sleep, eat a balanced meal (do not fast!), drink 2-3 extra glasses of water, '
                .'and avoid alcohol for 24 hours and smoking for 2 hours before your appointment.',
        };

        return ['answer' => $answer, 'suggestions' => ['Do I need to fast?', 'Can I drink coffee?', 'Does the needle hurt?']];
    }

    /**
     * The age and weight rules, or a verdict when the message includes a weight ("I weigh 45 kg").
     * Numbers come from Eligibility so they can never disagree with the real check.
     *
     * @return array{answer: string, suggestions: list<string>}
     */
    private static function weightAndAge(string $message): array
    {
        $minKg = Eligibility::MIN_WEIGHT_KG;
        $minLbs = round($minKg * 2.20462);
        $rules = "at least {$minKg} kg ({$minLbs} lbs) and be between ".Eligibility::MIN_AGE.' and '.Eligibility::MAX_AGE.' years old';

        if (preg_match('/(\d+(?:\.\d+)?)\s*(kg|kilos?|lbs?|pounds?)/', mb_strtolower($message), $m)) {
            $value = (float) $m[1];
            $isPounds = str_contains($m[2], 'lb') || str_contains($m[2], 'pound');
            $kg = $isPounds ? $value * 0.453592 : $value;

            $answer = $kg < $minKg
                ? sprintf('Whole blood donation requires a minimum weight of %d kg (%d lbs) for your safety. At %.0f %s, donating a standard 450 mL unit could cause dizziness or low blood pressure. ', $minKg, $minLbs, $value, $m[2])
                    .'You are warmly invited to participate in blood drive awareness activities or consult clinic staff for personalized guidance.'
                : sprintf('At %.0f %s (~%.1f kg), you meet the weight requirement! Donors must weigh %s.', $value, $m[2], $kg, $rules);
        } else {
            $answer = "To donate whole blood, donors must weigh {$rules}. "
                .'These standards ensure that taking a standard 450 mL donation does not affect your blood volume or cause adverse reactions.';
        }

        return ['answer' => $answer, 'suggestions' => ['Am I eligible to donate?', 'When is the next blood drive?', 'How should I prepare?']];
    }

    /**
     * @return array{answer: string, suggestions: list<string>, action?: array{string, string}}
     */
    private static function fixedAnswer(string $intent): array
    {
        self::$answers ??= require __DIR__.'/answers.php';

        return self::$answers[$intent] ?? self::$answers['general'];
    }

    /**
     * Turn the [label, route name] pair into [label, url].
     */
    private static function withAction(array $reply): array
    {
        if (isset($reply['action'])) {
            [$label, $route] = $reply['action'];
            $reply['action'] = ['label' => __($label), 'url' => route($route)];
        }

        return $reply;
    }
}
