<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\User;
use App\Support\Booker;
use App\Support\Eligibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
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
    public function store(Request $request, Booker $booker): RedirectResponse
    {
        $donor = $this->donor($request);

        $data = $request->validate([
            'blood_drive_id' => ['required', 'integer', 'exists:blood_drives,id'],
        ]);

        $result = $booker->book($donor, $data['blood_drive_id']);

        if (is_string($result)) {
            return back()->withErrors(['booking' => $result]);
        }

        return redirect()->route('appointments.index')->with('status', __('Booked! See you at :title on :date.', [
            'title' => $result->title,
            'date' => $result->drive_date->format('M j, Y'),
        ]));
    }

    /**
     * Download one of the donor's own bookings as an .ics calendar event.
     */
    public function calendar(Request $request, Appointment $appointment): Response
    {
        $this->ownAppointment($request, $appointment);
        abort_unless($appointment->isChangeable(), 404);

        $drive = $appointment->drive;
        $start = Carbon::parse($drive->drive_date->toDateString().' '.$drive->start_time);
        $end = Carbon::parse($drive->drive_date->toDateString().' '.$drive->end_time);

        // RFC 5545: text values escape \ ; , and newlines; lines end with CRLF.
        $escape = fn (string $text) => str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], $text);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.config('app.name').'//Appointments//EN',
            'BEGIN:VEVENT',
            "UID:appointment-{$appointment->id}@".parse_url(config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis'), // floating local time: same clock time in any calendar
            'DTEND:'.$end->format('Ymd\THis'),
            'SUMMARY:'.$escape($drive->title),
            'LOCATION:'.$escape($drive->location),
            'DESCRIPTION:'.$escape(__('Blood donation appointment. Eat well and drink water beforehand.')),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="blood-donation-'.$drive->drive_date->toDateString().'.ics"',
        ]);
    }

    /**
     * Cancel one of the donor's own bookings. The slot is free again straight away.
     */
    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->ownAppointment($request, $appointment);

        if (! $appointment->isChangeable()) {
            return back()->withErrors(['booking' => __('This appointment can no longer be changed.')]);
        }

        $appointment->update(['status' => 'cancelled']);

        return redirect()->route('appointments.index')->with('status', __('Appointment cancelled.'));
    }

    /**
     * Move one of the donor's own bookings to a different drive.
     */
    public function reschedule(Request $request, Appointment $appointment, Booker $booker): RedirectResponse
    {
        $this->ownAppointment($request, $appointment);

        $data = $request->validate([
            'blood_drive_id' => ['required', 'integer', 'exists:blood_drives,id'],
        ]);

        $result = $booker->reschedule($appointment, $data['blood_drive_id']);

        if (is_string($result)) {
            return back()->withErrors(['booking' => $result]);
        }

        return redirect()->route('appointments.index')->with('status', __('Moved to :title on :date.', [
            'title' => $result->title,
            'date' => $result->drive_date->format('M j, Y'),
        ]));
    }

    /**
     * Only donors book appointments; admins run the clinic.
     */
    private function donor(Request $request): User
    {
        abort_if($request->user()->isAdmin(), 403);

        return $request->user();
    }

    /**
     * Donors may only touch their own bookings. Anyone else's looks like "not found".
     */
    private function ownAppointment(Request $request, Appointment $appointment): void
    {
        abort_unless($this->donor($request)->id === $appointment->donor_id, 404);
    }
}
