<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $donor->name }}
            </h2>
            <a href="{{ route('admin.donors.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">{{ __('← Back to donors') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <!-- Account status -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-sm text-gray-500">{{ __('Account status') }}</p>
                    @if ($donor->isActive())
                        <p class="text-lg font-semibold text-green-700">{{ __('Active') }}</p>
                    @else
                        <p class="text-lg font-semibold text-gray-500">{{ __('Deactivated') }}</p>
                        <p class="text-sm text-gray-500">{{ __('This donor cannot log in.') }}</p>
                    @endif
                </div>

                <form method="POST" action="{{ route('admin.donors.status', $donor) }}">
                    @csrf
                    @method('PATCH')
                    @if ($donor->isActive())
                        <input type="hidden" name="status" value="deactivated">
                        <x-danger-button data-confirm="{{ __('Deactivate this donor? They will be logged out and unable to log in.') }}">
                            {{ __('Deactivate account') }}
                        </x-danger-button>
                    @else
                        <input type="hidden" name="status" value="active">
                        <x-primary-button>{{ __('Activate account') }}</x-primary-button>
                    @endif
                </form>
            </div>

            <!-- Eligibility -->
            @php($eligibility = $donor->eligibility())
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between gap-4">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Donation Eligibility') }}</h3>
                    @if ($eligibility->eligible === true)
                        <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">{{ __('Eligible') }}</span>
                    @elseif ($eligibility->eligible === false)
                        <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">{{ __('Not eligible') }}</span>
                    @else
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">{{ __('Unknown') }}</span>
                    @endif
                </div>
                <p class="mt-3 text-sm text-gray-700">{{ $eligibility->reason }}</p>
                @if ($eligibility->nextEligibleDate)
                    <p class="mt-1 text-sm text-gray-500">{{ __('Next eligible date: :date', ['date' => $eligibility->nextEligibleDate->format('M j, Y')]) }}</p>
                @endif
                @foreach ($eligibility->notes as $note)
                    <p class="mt-2 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-800">{{ $note }}</p>
                @endforeach
                @if ($donor->isActive())
                    <a href="{{ route('admin.donations.create', ['donor' => $donor->id]) }}" class="mt-4 inline-block rounded border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-50">{{ __('Log walk-in donation') }}</a>
                @endif
            </div>

            <!-- Personal details -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Personal Details') }}</h3>
                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    <div><dt class="text-gray-500">{{ __('Email') }}</dt><dd class="text-gray-900">{{ $donor->email }}</dd></div>
                    <div><dt class="text-gray-500">{{ __('Contact Number') }}</dt><dd class="text-gray-900">{{ $donor->contact_number ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">{{ __('Blood Type') }}</dt><dd><span class="inline-block rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $donor->blood_type }}</span></dd></div>
                    <div><dt class="text-gray-500">{{ __('Date of Birth') }}</dt><dd class="text-gray-900">{{ $donor->date_of_birth ? $donor->date_of_birth->format('M j, Y').' ('.$donor->date_of_birth->age.' yrs)' : '—' }}</dd></div>
                    <div><dt class="text-gray-500">{{ __('Gender') }}</dt><dd class="text-gray-900">{{ $donor->gender ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">{{ __('Weight') }}</dt><dd class="text-gray-900">{{ $donor->weight_kg ? $donor->weight_kg.' kg' : '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-gray-500">{{ __('Address') }}</dt><dd class="text-gray-900">{{ $donor->address ?? '—' }}</dd></div>
                    <div><dt class="text-gray-500">{{ __('Last Donation') }}</dt><dd class="text-gray-900">{{ $donor->last_donation_date?->format('M j, Y') ?? __('Never') }}</dd></div>
                    <div><dt class="text-gray-500">{{ __('Registered') }}</dt><dd class="text-gray-900">{{ $donor->created_at?->format('M j, Y') }}</dd></div>
                </dl>
            </div>

            <!-- Medical screening -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Medical Screening') }}</h3>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">{{ __('Travelled abroad (last 12 months)') }}</dt>
                        <dd class="text-gray-900 text-right">{{ $donor->recent_travel ? __('Yes').' — '.$donor->travel_details : __('No') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">{{ __('Taking medication') }}</dt>
                        <dd class="text-gray-900 text-right">{{ $donor->on_medication ? __('Yes').' — '.$donor->medication_details : __('No') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">{{ __('Tattoo or piercing (last 12 months)') }}</dt>
                        <dd class="text-gray-900">{{ $donor->recent_tattoo_or_piercing ? __('Yes') : __('No') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">{{ __('Pregnant') }}</dt>
                        <dd class="text-gray-900">{{ $donor->is_pregnant ? __('Yes') : __('No') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-500">{{ __('Chronic conditions') }}</dt>
                        <dd class="text-gray-900 text-right">{{ $donor->chronic_conditions ?? __('None reported') }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
