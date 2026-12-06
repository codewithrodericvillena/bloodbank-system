<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Short plain-language insights for the dashboards.
 * Ported from the original system's ai_engine/insights.py (it is rule-based, so no Python is needed).
 */
final class Insights
{
    public const IMPACT_FACTS = [
        'A single blood donation can be separated into red cells, plasma, and platelets, helping up to three different patients.',
        'Red blood cells from a donation can be stored for up to 42 days, but platelets last only about five, which is why regular donors matter so much.',
        'Someone needs blood roughly every two minutes, which is part of why a steady donor base matters more than occasional large drives.',
        'Type O negative donors are especially valuable in emergencies because their blood can be given to a patient of any blood type.',
        'The average whole blood donation is about 450 milliliters, roughly one unit, and a healthy adult body replaces that fluid volume within 24 to 48 hours.',
    ];

    /**
     * One fact per day, the same for everybody, rotating through the list.
     */
    public static function dailyFact(?CarbonInterface $today = null): string
    {
        $today ??= today();

        return __(self::IMPACT_FACTS[($today->year * 366 + $today->dayOfYear) % count(self::IMPACT_FACTS)]);
    }

    /**
     * A one-glance summary of the stock, for admins.
     *
     * @param  Collection<string, array{units: int, level: string}>  $stock  from BloodUnit::stockSummary()
     * @return array{headline: string, detail: string, tone: string}
     */
    public static function stock(Collection $stock): array
    {
        $critical = $stock->filter(fn (array $info) => $info['level'] === 'critical')->keys()->sort()->values();
        $low = $stock->filter(fn (array $info) => $info['level'] === 'low')->keys()->sort()->values();

        if ($critical->isNotEmpty()) {
            return [
                'headline' => trans_choice('Critical stock: :types needs urgent replenishment.|Critical stock: :types need urgent replenishment.', $critical->count(), ['types' => $critical->implode(', ')]),
                'detail' => __('Consider logging a blood request for these types, then use "Find donors" to contact matching eligible donors.'),
                'tone' => 'critical',
            ];
        }

        if ($low->isNotEmpty()) {
            return [
                'headline' => __('Running low: :types.', ['types' => $low->implode(', ')]),
                'detail' => __('Stock is not critical yet, but scheduling a blood drive focused on these types would help avoid a shortage.'),
                'tone' => 'warning',
            ];
        }

        return [
            'headline' => __('All blood types are at sufficient or moderate levels.'),
            'detail' => __('No immediate action is needed based on current stock.'),
            'tone' => 'good',
        ];
    }
}
