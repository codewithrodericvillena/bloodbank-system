<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Can this donor give blood today, and if not, why not?
 * Mirrors the clinic rules of the original system (ai_engine/eligibility.py).
 */
final readonly class Eligibility
{
    public const MIN_AGE = 18;

    public const MAX_AGE = 65;

    public const MIN_WEIGHT_KG = 50;

    public const DAYS_BETWEEN_DONATIONS = 90;

    /**
     * @param  bool|null  $eligible  null = unknown (no birth date yet)
     * @param  list<string>  $notes  advice that does not block donating
     */
    public function __construct(
        public ?bool $eligible,
        public string $reason,
        public ?CarbonInterface $nextEligibleDate = null,
        public array $notes = [],
    ) {}

    /**
     * Whole days left until the donor may donate again (null when no waiting period applies).
     */
    public function daysUntilEligible(?CarbonInterface $today = null): ?int
    {
        if ($this->nextEligibleDate === null) {
            return null;
        }

        $today = ($today ?? today())->copy()->startOfDay();

        return max(0, (int) $today->diffInDays($this->nextEligibleDate, false));
    }

    public static function check(User $donor, ?CarbonInterface $today = null): self
    {
        $today = ($today ?? today())->copy()->startOfDay();

        if ($donor->date_of_birth === null) {
            return new self(null, __('Add your date of birth to your profile so the system can check age eligibility.'));
        }

        $age = (int) $donor->date_of_birth->diffInYears($today);

        if ($age < self::MIN_AGE) {
            return new self(false, __('Donors must be at least :min years old. You are currently :age.', ['min' => self::MIN_AGE, 'age' => $age]));
        }

        if ($age > self::MAX_AGE) {
            return new self(false, __('Donors above :max need medical clearance from clinic staff before donating.', ['max' => self::MAX_AGE]));
        }

        if ($donor->weight_kg !== null && (float) $donor->weight_kg < self::MIN_WEIGHT_KG) {
            return new self(false, __('Donors should weigh at least :min kg to safely donate a standard unit of blood.', ['min' => self::MIN_WEIGHT_KG]));
        }

        if ($donor->last_donation_date !== null) {
            $daysSince = (int) $donor->last_donation_date->diffInDays($today);

            if ($daysSince < self::DAYS_BETWEEN_DONATIONS) {
                $next = $donor->last_donation_date->copy()->addDays(self::DAYS_BETWEEN_DONATIONS);

                return new self(
                    false,
                    __('You can donate again on :date. Whole blood donors need :days days between donations.', [
                        'date' => $next->format('F j, Y'),
                        'days' => self::DAYS_BETWEEN_DONATIONS,
                    ]),
                    $next,
                );
            }
        }

        // Hard blocks. Medication and chronic conditions only add advice below.
        if ($donor->is_pregnant) {
            return new self(false, __('Donors who are currently pregnant cannot donate blood.'));
        }

        if ($donor->recent_tattoo_or_piercing) {
            return new self(false, __('A recent tattoo or piercing requires a 6 month waiting period before donating. Update your profile once that time has passed.'));
        }

        if ($donor->recent_travel) {
            return new self(false, __('Recent travel outside the Philippines or to a malaria-risk area needs clinic staff clearance before donating. Please visit the clinic in person.'));
        }

        $notes = [];

        if ($donor->on_medication) {
            $notes[] = __('You indicated you are currently on medication. Most medications do not prevent donation, but please mention it to clinic staff when you arrive.');
        }

        if ($donor->chronic_conditions) {
            $notes[] = __('You have a chronic condition on file. Clinic staff will review it with you before you donate.');
        }

        return new self(true, __('You currently meet the basic eligibility requirements for blood donation.'), notes: $notes);
    }
}
