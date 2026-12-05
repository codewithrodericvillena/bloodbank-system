<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Contact Number -->
        <div class="mt-4">
            <x-input-label for="contact_number" :value="__('Contact Number')" />
            <x-text-input id="contact_number" class="block mt-1 w-full" type="text" name="contact_number" :value="old('contact_number')" required autocomplete="tel" />
            <x-input-error :messages="$errors->get('contact_number')" class="mt-2" />
        </div>

        <!-- Date of Birth -->
        <div class="mt-4">
            <x-input-label for="date_of_birth" :value="__('Date of Birth')" />
            <x-text-input id="date_of_birth" class="block mt-1 w-full" type="date" name="date_of_birth" :value="old('date_of_birth')" />
            <x-input-error :messages="$errors->get('date_of_birth')" class="mt-2" />
        </div>

        <!-- Gender -->
        <div class="mt-4">
            <x-input-label for="gender" :value="__('Gender')" />
            <select id="gender" name="gender" class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">-- Select --</option>
                @foreach (['Male', 'Female', 'Prefer not to say'] as $gender)
                    <option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ $gender }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('gender')" class="mt-2" />
        </div>

        <!-- Blood Type -->
        <div class="mt-4">
            <x-input-label for="blood_type" :value="__('Blood Type')" />
            <select id="blood_type" name="blood_type" required class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                @foreach (['Unknown', 'O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'] as $type)
                    <option value="{{ $type }}" @selected(old('blood_type', 'Unknown') === $type)>{{ $type }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('blood_type')" class="mt-2" />
        </div>

        <!-- Medical Screening -->
        <fieldset class="mt-6 p-4 border border-gray-200 rounded-md">
            <legend class="px-1 text-sm font-medium text-gray-700">{{ __('Medical Screening') }}</legend>
            <p class="text-xs text-gray-500">{{ __('Check any that apply to you. This helps the clinic check your eligibility to donate.') }}</p>

            <!-- Recent Travel -->
            <label for="recent_travel" class="mt-3 flex items-center">
                <input id="recent_travel" type="checkbox" name="recent_travel" value="1" @checked(old('recent_travel')) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="ms-2 text-sm text-gray-600">{{ __('I travelled outside the country in the last 12 months') }}</span>
            </label>
            <x-text-input id="travel_details" class="block mt-1 w-full" type="text" name="travel_details" :value="old('travel_details')" placeholder="{{ __('Where and when?') }}" />
            <x-input-error :messages="$errors->get('travel_details')" class="mt-2" />

            <!-- Medication -->
            <label for="on_medication" class="mt-3 flex items-center">
                <input id="on_medication" type="checkbox" name="on_medication" value="1" @checked(old('on_medication')) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="ms-2 text-sm text-gray-600">{{ __('I am currently taking medication') }}</span>
            </label>
            <x-text-input id="medication_details" class="block mt-1 w-full" type="text" name="medication_details" :value="old('medication_details')" placeholder="{{ __('Which medication?') }}" />
            <x-input-error :messages="$errors->get('medication_details')" class="mt-2" />

            <!-- Tattoo or Piercing -->
            <label for="recent_tattoo_or_piercing" class="mt-3 flex items-center">
                <input id="recent_tattoo_or_piercing" type="checkbox" name="recent_tattoo_or_piercing" value="1" @checked(old('recent_tattoo_or_piercing')) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="ms-2 text-sm text-gray-600">{{ __('I got a tattoo or piercing in the last 12 months') }}</span>
            </label>

            <!-- Pregnancy -->
            <label for="is_pregnant" class="mt-3 flex items-center">
                <input id="is_pregnant" type="checkbox" name="is_pregnant" value="1" @checked(old('is_pregnant')) class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="ms-2 text-sm text-gray-600">{{ __('I am currently pregnant') }}</span>
            </label>

            <!-- Chronic Conditions -->
            <div class="mt-3">
                <x-input-label for="chronic_conditions" :value="__('Chronic conditions (optional)')" />
                <x-text-input id="chronic_conditions" class="block mt-1 w-full" type="text" name="chronic_conditions" :value="old('chronic_conditions')" placeholder="{{ __('e.g. hypertension, diabetes') }}" />
                <x-input-error :messages="$errors->get('chronic_conditions')" class="mt-2" />
            </div>
        </fieldset>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
