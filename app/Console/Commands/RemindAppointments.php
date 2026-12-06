<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('appointments:remind')]
#[Description('Remind donors the day before their blood drive appointment')]
class RemindAppointments extends Command
{
    public function handle(): int
    {
        $due = Appointment::query()
            ->active()
            ->whereHas('drive', fn ($drive) => $drive->where('status', 'upcoming')->whereDate('drive_date', today()->addDay()))
            ->where(fn ($query) => $query->whereNull('reminded_drive_id')->orWhereColumn('reminded_drive_id', '!=', 'blood_drive_id'))
            ->with(['donor', 'drive'])
            ->get();

        foreach ($due as $appointment) {
            $appointment->donor->notify(new AppointmentReminder($appointment));
            $appointment->forceFill(['reminded_drive_id' => $appointment->blood_drive_id])->save();
        }

        $this->info("Sent {$due->count()} reminder(s).");

        return self::SUCCESS;
    }
}
