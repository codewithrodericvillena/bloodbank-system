<?php

namespace App\Support;

use App\Models\User;

/**
 * One compatible donor for a blood request, with what we know about them today.
 */
final readonly class DonorMatch
{
    public function __construct(
        public User $donor,
        public Eligibility $eligibility,
        public bool $exactType,
    ) {}

    /**
     * Whole days since this donor last gave blood (null if never).
     */
    public function daysSinceLastDonation(): ?int
    {
        return $this->donor->last_donation_date === null
            ? null
            : (int) $this->donor->last_donation_date->diffInDays(today());
    }

    public function isEligible(): bool
    {
        return $this->eligibility->eligible === true;
    }
}
