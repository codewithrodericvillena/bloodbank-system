<?php

namespace App\Support\Assistant;

/**
 * Works out what a chat message is about: scores every intent and picks the best one.
 * Port of the original system's ai_engine/nlu.py (phrases with weights, typo tolerance,
 * English and Tagalog/Taglish). The phrase table lives in intents.php.
 */
final class Nlu
{
    private const FUZZY_THRESHOLD = 0.82;

    private const FUZZY_WEIGHT = 3;

    /** @var array{phrases: array<string, list<array{string, int}>>, anchors: array<string, list<string>>}|null */
    private static ?array $table = null;

    /**
     * Blood types in the text, in order: "O+", "ab-", "O positive", "B neg".
     *
     * @return list<string>
     */
    public static function extractBloodTypes(string $text): array
    {
        $found = [];

        preg_match_all('/\b(AB|A|B|O)[+-]/', strtoupper($text), $symbols);
        foreach ($symbols[0] as $type) {
            $found[] = $type;
        }

        preg_match_all('/\b(AB|A|B|O)\s+(positive|pos|negative|neg)\b/i', $text, $words, PREG_SET_ORDER);
        foreach ($words as $match) {
            $found[] = strtoupper($match[1]).(str_contains(strtolower($match[2]), 'pos') ? '+' : '-');
        }

        return array_values(array_unique($found));
    }

    /**
     * The best-scoring intent ("general" when nothing matched) and every intent's score.
     *
     * @return array{0: string, 1: array<string, int>}
     */
    public static function classify(string $message): array
    {
        $table = self::table();
        $text = mb_strtolower(trim($message));
        $scores = array_fill_keys(array_keys($table['phrases']), 0);

        foreach ($table['phrases'] as $intent => $phrases) {
            foreach ($phrases as [$phrase, $weight]) {
                if (preg_match(self::phrasePattern($phrase), $text)) {
                    $scores[$intent] += $weight;
                }
            }
        }

        // Typos: a word that is nearly an anchor word counts, e.g. "eligble" for "eligible".
        preg_match_all('/[a-z]+/', $text, $found);
        foreach ($found[0] as $word) {
            if (strlen($word) < 4) {
                continue;
            }
            foreach ($table['anchors'] as $intent => $anchors) {
                if (self::similarity($word, $anchors) >= self::FUZZY_THRESHOLD) {
                    $scores[$intent] += self::FUZZY_WEIGHT;
                }
            }
        }

        // Mentioning blood types hints at a compatibility question.
        $types = self::extractBloodTypes($message);
        if ($types !== []) {
            $scores['compatibility'] += 4 * min(count($types), 2);
        }

        $best = 'general';
        $bestScore = 0;
        foreach ($scores as $intent => $score) { // first highest wins, like the original
            if ($score > $bestScore) {
                $best = $intent;
                $bestScore = $score;
            }
        }

        return [$best, $scores];
    }

    /**
     * Phrases match at a word start. A single word must also end on a word boundary,
     * except stems like "thank" that should match "thanks" and "thanking".
     */
    private static function phrasePattern(string $phrase): string
    {
        $phrase = trim($phrase);
        $body = preg_quote($phrase, '/');
        $isSingleWord = ! str_contains($phrase, ' ') && ! str_contains($phrase, '-');
        $isStem = in_array($phrase, ['donat', 'thank', 'travel'], true);

        return '/\b'.$body.($isSingleWord && ! $isStem ? '\b' : '').'/i';
    }

    /**
     * Best 0..1 similarity between a word and any anchor (same measure as Python's SequenceMatcher.ratio).
     *
     * @param  list<string>  $anchors
     */
    private static function similarity(string $word, array $anchors): float
    {
        $best = 0.0;
        foreach ($anchors as $anchor) {
            similar_text($word, $anchor, $percent);
            $best = max($best, $percent / 100);
        }

        return $best;
    }

    private static function table(): array
    {
        return self::$table ??= require __DIR__.'/intents.php';
    }
}
