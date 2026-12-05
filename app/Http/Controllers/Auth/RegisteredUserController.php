<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'contact_number' => ['required', 'string', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['Male', 'Female', 'Prefer not to say'])],
            'blood_type' => ['required', Rule::in(['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'Unknown'])],
            'recent_travel' => ['boolean'],
            'travel_details' => ['nullable', 'required_if_accepted:recent_travel', 'string', 'max:255'],
            'on_medication' => ['boolean'],
            'medication_details' => ['nullable', 'required_if_accepted:on_medication', 'string', 'max:255'],
            'recent_tattoo_or_piercing' => ['boolean'],
            'is_pregnant' => ['boolean'],
            'chronic_conditions' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'contact_number' => $request->contact_number,
            'date_of_birth' => $request->date_of_birth,
            'gender' => $request->gender,
            'blood_type' => $request->blood_type,
            'recent_travel' => $request->boolean('recent_travel'),
            // Details only make sense when the box is checked.
            'travel_details' => $request->boolean('recent_travel') ? $request->travel_details : null,
            'on_medication' => $request->boolean('on_medication'),
            'medication_details' => $request->boolean('on_medication') ? $request->medication_details : null,
            'recent_tattoo_or_piercing' => $request->boolean('recent_tattoo_or_piercing'),
            'is_pregnant' => $request->boolean('is_pregnant'),
            'chronic_conditions' => $request->chronic_conditions,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
