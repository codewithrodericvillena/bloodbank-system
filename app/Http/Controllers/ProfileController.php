<?php

namespace App\Http\Controllers;

use App\Http\Requests\DonorDetailsUpdateRequest;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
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

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
