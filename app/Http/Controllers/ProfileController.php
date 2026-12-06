<?php

namespace App\Http\Controllers;

use App\Http\Requests\DonorDetailsUpdateRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\BloodUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Update the donor's personal details and medical screening answers.
     */
    public function updateDonorDetails(DonorDetailsUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Details only make sense while their box is checked.
        if (! $data['recent_travel']) {
            $data['travel_details'] = null;
        }
        if (! $data['on_medication']) {
            $data['medication_details'] = null;
        }

        $request->user()->update($data);

        return Redirect::route('profile.edit')->with('status', 'donor-details-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Donation and blood unit records must be kept (medical traceability), so the database refuses the delete.
        if ($user->donations()->exists() || BloodUnit::where('donor_id', $user->id)->exists()) {
            throw ValidationException::withMessages([
                'password' => __('Your account has donation records that the blood bank must keep, so it cannot be deleted. Contact us and staff can deactivate it instead.'),
            ])->errorBag('userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
