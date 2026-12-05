<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Donor Details') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Keep your details and medical screening answers up to date so the clinic can check your eligibility.') }}
        </p>
    </header>

    <form method="post" action="{{ route('profile.donor-details.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="contact_number" :value="__('Contact Number')" />
            <x-text-input id="contact_number" name="contact_number" type="text" class="mt-1 block w-full" :value="old('contact_number', $user->contact_number)" required autocomplete="tel" />
            <x-input-error class="mt-2" :messages="$errors->get('contact_number')" />
        </div>

        <div>
            <x-input-label for="date_of_birth" :value="__('Date of Birth')" />
            <x-text-input id="date_of_birth" name="date_of_birth" type="date" class="mt-1 block w-full" :value="old('date_of_birth', $user->date_of_birth?->format('Y-m-d'))" />
            <x-input-error class="mt-2" :messages="$errors->get('date_of_birth')" />
        </div>

        <div>
            <x-input-label for="gender" :value="__('Gender')" />
            <select id="gender" name="gender" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">-- Select --</option>
                @foreach (\App\Models\User::GENDERS as $gender)
                    <option value="{{ $gender }}" @selected(old('gender', $user->gender) === $gender)>{{ $gender }}</option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('gender')" />
        </div>

        <div>
            <x-input-label for="blood_type" :value="__('Blood Type')" />
            <select id="blood_type" name="blood_type" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @foreach (\App\Models\User::BLOOD_TYPES as $type)
                    <option value="{{ $type }}" @selected(old('blood_type', $user->blood_type) === $type)>{{ $type }}</option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('blood_type')" />
        </div>

        <div>
            <x-input-label for="weight_kg" :value="__('Weight (kg)')" />
            <x-text-input id="weight_kg" name="weight_kg" type="number" step="0.1" min="30" max="300" class="mt-1 block w-full" :value="old('weight_kg', $user->weight_kg)" />
            <p class="mt-1 text-xs text-gray-500">{{ __('Donors must weigh at least 50 kg.') }}</p>
            <x-input-error class="mt-2" :messages="$errors->get('weight_kg')" />
        </div>

        <div>
            <x-input-label for="address" :value="__('Address')" />
            <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address', $user->address)" autocomplete="street-address" />
            <x-input-error class="mt-2" :messages="$errors->get('address')" />
        </div>

        <fieldset class="p-4 border border-gray-200 rounded-md space-y-3">
            <legend class="px-1 text-sm font-medium text-gray-700">{{ __('Medical Screening') }}</legend>

            <label for="profile_recent_travel" class="flex items-center">
                <input id="profile_recent_travel" type="checkbox" name="recent_travel" value="1" @checked(old('recent_travel', $user->recent_travel)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="ms-2 text-sm text-gray-600">{{ __('I travelled outside the country in the last 12 months') }}</span>
            </label>
            <x-text-input id="travel_details" name="travel_details" type="text" class="block w-full" :value="old('travel_details', $user->travel_details)" placeholder="{{ __('Where and when?') }}" />
            <x-input-error class="mt-2" :messages="$errors->get('travel_details')" />

            <label for="profile_on_medication" class="flex items-center">
                <input id="profile_on_medication" type="checkbox" name="on_medication" value="1" @checked(old('on_medication', $user->on_medication)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="ms-2 text-sm text-gray-600">{{ __('I am currently taking medication') }}</span>
            </label>
            <x-text-input id="medication_details" name="medication_details" type="text" class="block w-full" :value="old('medication_details', $user->medication_details)" placeholder="{{ __('Which medication?') }}" />
            <x-input-error class="mt-2" :messages="$errors->get('medication_details')" />

            <label for="profile_recent_tattoo_or_piercing" class="flex items-center">
                <input id="profile_recent_tattoo_or_piercing" type="checkbox" name="recent_tattoo_or_piercing" value="1" @checked(old('recent_tattoo_or_piercing', $user->recent_tattoo_or_piercing)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="ms-2 text-sm text-gray-600">{{ __('I got a tattoo or piercing in the last 12 months') }}</span>
            </label>

            <label for="profile_is_pregnant" class="flex items-center">
                <input id="profile_is_pregnant" type="checkbox" name="is_pregnant" value="1" @checked(old('is_pregnant', $user->is_pregnant)) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="ms-2 text-sm text-gray-600">{{ __('I am currently pregnant') }}</span>
            </label>

            <div>
                <x-input-label for="chronic_conditions" :value="__('Chronic conditions (optional)')" />
                <x-text-input id="chronic_conditions" name="chronic_conditions" type="text" class="mt-1 block w-full" :value="old('chronic_conditions', $user->chronic_conditions)" placeholder="{{ __('e.g. hypertension, diabetes') }}" />
                <x-input-error class="mt-2" :messages="$errors->get('chronic_conditions')" />
            </div>
        </fieldset>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'donor-details-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
