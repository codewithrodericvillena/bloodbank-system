<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Booking and rescheduling blood drive appointments.
 * Both return the booked BloodDrive on success, or a message explaining what went wrong.
 */
class Booker
{
    public function book(User $donor, int $driveId): BloodDrive|string
    {
        try {
            // The transaction + lockForUpdate make people booking the last slot at the
            // same moment wait for each other, so a drive can never be overbooked.
            return DB::transaction(function () use ($donor, $driveId): BloodDrive|string {
                $drive = BloodDrive::lockForUpdate()->findOrFail($driveId);

                if ($problem = $this->problem($donor, $drive)) {
                    return $problem;
                }

                Appointment::create(['donor_id' => $donor->id, 'blood_drive_id' => $drive->id]);

                return $drive;
            });
        } catch (UniqueConstraintViolationException) {
            // The database's own safety net caught a double booking that slipped through.
            return __('You already booked this blood drive.');
        }
    }

    /**
     * Move an active booking to another drive. The old booking is cancelled only
     * if the new one succeeds: everything inside the transaction happens or none of it.
     */
    public function reschedule(Appointment $appointment, int $driveId): BloodDrive|string
    {
        try {
            return DB::transaction(function () use ($appointment, $driveId): BloodDrive|string {
                $current = Appointment::lockForUpdate()->findOrFail($appointment->id);

                if (! $current->isChangeable()) {
                    return __('This appointment can no longer be changed.');
                }

                if ($current->blood_drive_id === $driveId) {
                    return __('You are already booked for this blood drive.');
                }

                $drive = BloodDrive::lockForUpdate()->findOrFail($driveId);

                if ($problem = $this->problem($current->donor, $drive)) {
                    return $problem;
                }

                $keptStatus = $current->status; // a confirmed booking stays confirmed

                $current->update(['status' => 'cancelled']);
                Appointment::create([
                    'donor_id' => $current->donor_id,
                    'blood_drive_id' => $drive->id,
                    'status' => $keptStatus,
                ]);

                return $drive;
            });
        } catch (UniqueConstraintViolationException) {
            return __('You already booked this blood drive.');
        }
    }

    /**
     * Why this donor cannot book this (locked) drive, or null when they can.
     */
    private function problem(User $donor, BloodDrive $drive): ?string
    {
        if ($drive->status !== 'upcoming' || $drive->drive_date->lt(today())) {
            return __('This blood drive is no longer open for booking.');
        }

        $eligibility = Eligibility::check($donor, $drive->drive_date);
        if ($eligibility->eligible !== true) {
            return $eligibility->reason;
        }

        if ($donor->appointments()->active()->where('blood_drive_id', $drive->id)->exists()) {
            return __('You already booked this blood drive.');
        }

        if ($drive->slotsLeft() <= 0) {
            return __('This blood drive is fully booked.');
        }

        return null;
    }
}
