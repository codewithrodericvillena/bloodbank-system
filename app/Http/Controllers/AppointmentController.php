<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Support\Eligibility;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    /**
     * Open drives the donor can book, plus the donor's own bookings.
     */
    public function index(Request $request): View
    {
        $donor = $this->donor($request);

        $drives = BloodDrive::upcoming()->withSlotCount()->orderBy('drive_date')->orderBy('start_time')->get();

        return view('appointments.index', [
            'drives' => $drives,
            // Eligibility is judged on the day of each drive, not today: someone who
            // donated recently may still be fine to book a drive that is 3 months away.
            'eligibility' => $drives->mapWithKeys(fn (BloodDrive $drive) => [
                $drive->id => Eligibility::check($donor, $drive->drive_date),
            ]),
            'bookedDriveIds' => $donor->appointments()->active()->pluck('blood_drive_id')->all(),
            'appointments' => $donor->appointments()
                ->with('drive')
                ->orderByDesc(BloodDrive::select('drive_date')->whereColumn('blood_drives.id', 'appointments.blood_drive_id'))
                ->get(),
        ]);
    }

    /**
     * Book a slot at a blood drive.
     */
    public function store(Request $request): RedirectResponse
    {
        $donor = $this->donor($request);

        $data = $request->validate([
            'blood_drive_id' => ['required', 'integer', 'exists:blood_drives,id'],
        ]);

        try {
            // The transaction + lockForUpdate make people booking the last slot at the
            // same moment wait for each other, so a drive can never be overbooked.
            $result = DB::transaction(function () use ($donor, $data): BloodDrive|string {
                $drive = BloodDrive::lockForUpdate()->findOrFail($data['blood_drive_id']);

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

                Appointment::create(['donor_id' => $donor->id, 'blood_drive_id' => $drive->id]);

                return $drive;
            });
        } catch (UniqueConstraintViolationException) {
            // The database's own safety net caught a double booking that slipped through.
            $result = __('You already booked this blood drive.');
        }

        if (is_string($result)) {
            return back()->withErrors(['booking' => $result]);
        }

        return redirect()->route('appointments.index')->with('status', __('Booked! See you at :title on :date.', [
            'title' => $result->title,
            'date' => $result->drive_date->format('M j, Y'),
        ]));
    }

    /**
     * Only donors book appointments; admins run the clinic.
     */
    private function donor(Request $request)
    {
        abort_if($request->user()->isAdmin(), 403);

        return $request->user();
    }
}
