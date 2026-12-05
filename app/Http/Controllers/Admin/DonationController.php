<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\User;
use App\Support\DonationLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DonationController extends Controller
{
    /**
     * The "Log donation" form: from a booking (?appointment=ID) or for a walk-in.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $appointment = null;
        $donor = null;

        if ($request->filled('appointment')) {
            $appointment = Appointment::with(['donor', 'drive'])->findOrFail($request->integer('appointment'));

            if (! $appointment->canLogDonation()) {
                return redirect()->route('admin.appointments.index')
                    ->withErrors(['status' => __('A donation can only be logged for an active booking on or after the day of its drive.')]);
            }

            $donor = $appointment->donor;
        } elseif ($request->filled('donor')) {
            $donor = User::where('role', 'donor')->where('status', 'active')->findOrFail($request->integer('donor'));
        }

        return view('admin.donations.create', [
            'appointment' => $appointment,
            'donor' => $donor,
            'donors' => $donor ? collect() : User::where('role', 'donor')->where('status', 'active')->orderBy('name')->get(['id', 'name', 'blood_type']),
        ]);
    }

    /**
     * Record the donation: donation + blood unit + donor + appointment, all or nothing.
     */
    public function store(Request $request, DonationLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
            'donor_id' => ['required', Rule::exists('users', 'id')->where('role', 'donor')->where('status', 'active')],
            'donation_date' => ['required', 'date', 'before_or_equal:today'],
            'volume_ml' => ['required', 'integer', 'between:250,500'],
            'blood_type' => ['required', Rule::in(BloodUnit::BLOOD_TYPES)],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $logger->log($data);

        if (is_string($result)) {
            return back()->withInput()->withErrors(['donation' => $result]);
        }

        // Back to where the clinic worked from: the bookings list, or the walk-in donor's page.
        $redirect = $result->appointment_id
            ? redirect()->route('admin.appointments.index')
            : redirect()->route('admin.donors.show', $result->donor_id);

        return $redirect->with('status', __('Donation logged. Blood unit #:unit added to the inventory.', ['unit' => $result->blood_unit_id]));
    }
}
