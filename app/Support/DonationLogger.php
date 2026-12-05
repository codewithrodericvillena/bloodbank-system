<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Records that a donor really gave blood.
 *
 * Four things happen together or not at all:
 *   1. a Donation record (the donor's history)
 *   2. a BloodUnit in the inventory
 *   3. the donor's last donation date (starts the 90-day wait)
 *   4. the appointment, if any, becomes "completed"
 *
 * Returns the Donation, or a message explaining why it was refused.
 * Every check runs BEFORE the first write.
 *
 * @param  array{donor_id: int, appointment_id?: int|null, donation_date: string, volume_ml: int, blood_type: string, notes?: string|null}  $data
 */
class DonationLogger
{
    public function log(array $data): Donation|string
    {
        return DB::transaction(function () use ($data): Donation|string {
            $donor = User::lockForUpdate()->findOrFail($data['donor_id']);
            $date = Carbon::parse($data['donation_date'])->startOfDay();

            $appointment = null;
            if (! empty($data['appointment_id'])) {
                $appointment = Appointment::with('drive')->lockForUpdate()->findOrFail($data['appointment_id']);

                if ($appointment->donor_id !== $donor->id) {
                    return __('This appointment belongs to a different donor.');
                }

                if (! in_array($appointment->status, Appointment::ACTIVE_STATUSES, true)) {
                    return __('This appointment can no longer be completed.');
                }

                if ($date->lt($appointment->drive->drive_date)) {
                    return __('The donation cannot be dated before the blood drive.');
                }
            }

            // A unit must match its donor's blood type, when the donor knows it.
            if ($donor->blood_type !== 'Unknown' && $donor->blood_type !== $data['blood_type']) {
                return __("This donor's blood type is :type.", ['type' => $donor->blood_type]);
            }

            // Staff screen donors in person, so an unknown result (no birth date on file)
            // does not block recording blood that was really given. A definite "no" does.
            $eligibility = Eligibility::check($donor, $date);
            if ($eligibility->eligible === false) {
                return $eligibility->reason;
            }

            // ---- every check passed: write ----

            $unit = BloodUnit::create([
                'donor_id' => $donor->id,
                'blood_type' => $data['blood_type'],
                'units_available' => 1,
                'collection_date' => $date,
                'expiration_date' => $date->copy()->addDays(BloodUnit::SHELF_LIFE_DAYS),
            ]);

            $donation = Donation::create([
                'donor_id' => $donor->id,
                'appointment_id' => $appointment?->id,
                'blood_unit_id' => $unit->id,
                'donation_date' => $date,
                'volume_ml' => $data['volume_ml'],
                'notes' => $data['notes'] ?? null,
            ]);

            // forceFill: last_donation_date is deliberately not mass-assignable.
            $donor->forceFill([
                'last_donation_date' => $donor->last_donation_date?->gt($date) ? $donor->last_donation_date : $date,
                'blood_type' => $donor->blood_type === 'Unknown' ? $data['blood_type'] : $donor->blood_type,
            ])->save();

            $appointment?->update(['status' => 'completed']);

            return $donation;
        });
    }
}
