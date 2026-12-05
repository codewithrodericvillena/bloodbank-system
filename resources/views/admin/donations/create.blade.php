<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Log Donation') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if ($errors->has('donation'))
                <div class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('donation') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('admin.donations.store') }}" class="space-y-6">
                    @csrf

                    @if ($appointment)
                        <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">
                        <p class="text-sm text-gray-600">
                            {{ __('From the booking at :drive on :date.', ['drive' => $appointment->drive->title, 'date' => $appointment->drive->drive_date->format('M j, Y')]) }}
                        </p>
                    @endif

                    <!-- Donor -->
                    @if ($donor)
                        <input type="hidden" name="donor_id" value="{{ $donor->id }}">
                        <div class="rounded-md bg-gray-50 p-4 text-sm">
                            <p class="font-medium text-gray-900">{{ $donor->name }}</p>
                            <p class="text-gray-500">
                                {{ __('Blood type') }}: {{ $donor->blood_type }}
                                · {{ __('Last donation') }}: {{ $donor->last_donation_date?->format('M j, Y') ?? __('Never') }}
                            </p>
                        </div>
                    @else
                        <div>
                            <x-input-label for="donor_id" :value="__('Donor (walk-in)')" />
                            <select id="donor_id" name="donor_id" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">-- Select donor --</option>
                                @foreach ($donors as $option)
                                    <option value="{{ $option->id }}" @selected((int) old('donor_id') === $option->id)>{{ $option->name }} ({{ $option->blood_type }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('donor_id')" class="mt-2" />
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="donation_date" :value="__('Donation date')" />
                            <x-text-input id="donation_date" name="donation_date" type="date" max="{{ today()->format('Y-m-d') }}" class="mt-1 block w-full" :value="old('donation_date', today()->format('Y-m-d'))" required />
                            <x-input-error :messages="$errors->get('donation_date')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="blood_type" :value="__('Blood type')" />
                            <select id="blood_type" name="blood_type" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                @foreach (\App\Models\BloodUnit::BLOOD_TYPES as $type)
                                    <option value="{{ $type }}" @selected(old('blood_type', $donor?->blood_type) === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                            @if ($donor?->blood_type === 'Unknown')
                                <p class="mt-1 text-xs text-gray-500">{{ __('The donor did not know their type. It will be saved to their profile.') }}</p>
                            @endif
                            <x-input-error :messages="$errors->get('blood_type')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="volume_ml" :value="__('Volume (ml)')" />
                            <x-text-input id="volume_ml" name="volume_ml" type="number" min="250" max="500" class="mt-1 block w-full" :value="old('volume_ml', \App\Models\Donation::STANDARD_VOLUME_ML)" required />
                            <x-input-error :messages="$errors->get('volume_ml')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="notes" :value="__('Notes (optional)')" />
                        <x-text-input id="notes" name="notes" type="text" class="mt-1 block w-full" :value="old('notes')" />
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>

                    <p class="text-xs text-gray-500">
                        {{ __('This adds a blood unit to the inventory (expires in :days days), updates the donor\'s last donation date, and completes the booking if there is one.', ['days' => \App\Models\BloodUnit::SHELF_LIFE_DAYS]) }}
                    </p>

                    <div class="flex items-center gap-4">
                        <x-primary-button>{{ __('Log donation') }}</x-primary-button>
                        <a href="{{ $appointment ? route('admin.appointments.index') : route('admin.donors.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">{{ __('Cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
