<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\BloodDrive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    /**
     * All bookings, with filters by drive, status and donor.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'drive' => ['nullable', 'integer', 'exists:blood_drives,id'],
            'status' => ['nullable', Rule::in(Appointment::STATUSES)],
        ]);

        $appointments = Appointment::query()
            ->with(['donor', 'drive'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->whereHas('donor', function ($donor) use ($search) {
                    $donor->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%");
                });
            })
            ->when($filters['drive'] ?? null, fn ($query, $drive) => $query->where('blood_drive_id', $drive))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc(BloodDrive::select('drive_date')->whereColumn('blood_drives.id', 'appointments.blood_drive_id'))
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.appointments.index', [
            'appointments' => $appointments,
            'drives' => BloodDrive::orderByDesc('drive_date')->get(['id', 'title', 'drive_date']),
            'filters' => $filters,
        ]);
    }

    /**
     * Confirm a booking, mark a no-show, or cancel it.
     */
    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'no_show', 'cancelled'])],
        ]);

        if (! in_array($data['status'], $appointment->allowedStatuses(), true)) {
            return back()->withErrors([
                'status' => __('A :from appointment cannot be changed to :to.', [
                    'from' => str_replace('_', ' ', $appointment->status),
                    'to' => str_replace('_', ' ', $data['status']),
                ]),
            ]);
        }

        $appointment->update(['status' => $data['status']]);

        return back()->with('status', __('Appointment marked as :status.', ['status' => str_replace('_', ' ', $data['status'])]));
    }
}
