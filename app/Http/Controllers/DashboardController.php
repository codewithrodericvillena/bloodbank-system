<?php

namespace App\Http\Controllers;

use App\Models\BloodDrive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * The donor's home page. Admins have their own dashboard.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $donor = $request->user();

        if ($donor->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Profile details the eligibility check (or the clinic) still needs.
        $missing = collect([
            'date_of_birth' => __('date of birth'),
            'weight_kg' => __('weight'),
            'contact_number' => __('contact number'),
        ])->filter(fn (string $label, string $field) => blank($donor->{$field}))->values();

        if ($donor->blood_type === 'Unknown') {
            $missing->push(__('blood type'));
        }

        return view('dashboard', [
            'donor' => $donor,
            'eligibility' => $donor->eligibility(),
            'missing' => $missing,
            'drives' => BloodDrive::upcoming()->withSlotCount()->orderBy('drive_date')->orderBy('start_time')->limit(5)->get(),
        ]);
    }
}
