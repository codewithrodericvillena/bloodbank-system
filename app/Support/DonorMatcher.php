<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * "Who can give this blood right now?"
 */
class DonorMatcher
{
    /**
     * Every active donor whose blood type is compatible with the request,
     * eligible or not (donors with an unknown blood type cannot be matched).
     *
     * @return Collection<int, DonorMatch>
     */
    public function candidates(BloodRequest $request, ?CarbonInterface $today = null): Collection
    {
        return User::query()
            ->where('role', 'donor')
            ->where('status', 'active')
            ->whereIn('blood_type', BloodCompatibility::donorTypesFor($request->requested_blood_type))
            ->get()
            ->map(fn (User $donor) => new DonorMatch(
                $donor,
                Eligibility::check($donor, $today),
                $donor->blood_type === $request->requested_blood_type,
            ))
            ->values();
    }

    /**
     * The donors who can give today, best candidate first:
     *  1. the patient's own blood type (keeps universal O- donors in reserve)
     *  2. donors whose type fits fewer patient types
     *  3. donors who gave longest ago, or never
     *  4. name, so the order is stable
     *
     * @param  Collection<int, DonorMatch>  $candidates
     * @return Collection<int, DonorMatch>
     */
    public function rank(Collection $candidates): Collection
    {
        return $candidates
            ->filter(fn (DonorMatch $match) => $match->isEligible())
            ->sort(fn (DonorMatch $a, DonorMatch $b) => $this->sortKey($a) <=> $this->sortKey($b))
            ->values();
    }

    /**
     * @return array{int, int, int, string}
     */
    private function sortKey(DonorMatch $match): array
    {
        return [
            $match->exactType ? 0 : 1,
            count(BloodCompatibility::recipientsOf($match->donor->blood_type)),
            -($match->daysSinceLastDonation() ?? PHP_INT_MAX), // never donated = longest rested
            $match->donor->name,
        ];
    }
}
