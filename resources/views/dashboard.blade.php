<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <p class="text-lg text-gray-700">{{ __('Welcome back, :name.', ['name' => $donor->name]) }}</p>

            @if ($missing->isNotEmpty())
                <div class="rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    {{ __('Complete your profile: add your :items.', ['items' => $missing->implode(', ')]) }}
                    <a href="{{ route('profile.edit') }}" class="font-medium underline">{{ __('Go to profile') }}</a>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Eligibility -->
                <div class="lg:col-span-2 bg-white shadow-sm sm:rounded-lg p-6">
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

                    @if (($days = $eligibility->daysUntilEligible()) !== null)
                        <p class="mt-4 text-3xl font-semibold text-red-700">
                            {{ trans_choice(':count day|:count days', $days) }}
                            <span class="text-sm font-normal text-gray-500">{{ __('until you can donate again') }}</span>
                        </p>
                    @endif

                    @foreach ($eligibility->notes as $note)
                        <p class="mt-3 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-800">{{ $note }}</p>
                    @endforeach
                </div>

                <!-- My details -->
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('My Details') }}</h3>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between"><dt class="text-gray-500">{{ __('Blood type') }}</dt><dd><span class="inline-block rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $donor->blood_type }}</span></dd></div>
                        <div class="flex justify-between"><dt class="text-gray-500">{{ __('Age') }}</dt><dd class="text-gray-900">{{ $donor->date_of_birth?->age ?? '—' }}</dd></div>
                        <div class="flex justify-between"><dt class="text-gray-500">{{ __('Weight') }}</dt><dd class="text-gray-900">{{ $donor->weight_kg ? $donor->weight_kg.' kg' : '—' }}</dd></div>
                        <div class="flex justify-between"><dt class="text-gray-500">{{ __('Last donation') }}</dt><dd class="text-gray-900">{{ $donor->last_donation_date?->format('M j, Y') ?? __('Never') }}</dd></div>
                    </dl>
                    <a href="{{ route('profile.edit') }}" class="mt-4 inline-block text-sm text-indigo-700 underline">{{ __('Update my details') }}</a>
                </div>
            </div>

            <!-- Upcoming drives -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Upcoming Blood Drives') }}</h3>

                <div class="mt-4 divide-y divide-gray-100">
                    @forelse ($drives as $drive)
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <div>
                                <p class="font-medium text-gray-900">{{ $drive->title }}</p>
                                <p class="text-sm text-gray-500">{{ $drive->location }}</p>
                            </div>
                            <div class="text-sm text-gray-700 sm:text-right">
                                <p>{{ $drive->drive_date->format('l, M j, Y') }}</p>
                                <p class="text-gray-500">{{ $drive->timeRange() }} · @if ($drive->slotsLeft() > 0){{ trans_choice(':count slot left|:count slots left', $drive->slotsLeft()) }}@else{{ __('Fully booked') }}@endif</p>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-gray-500">{{ __('No blood drives are scheduled right now. Check back soon.') }}</p>
                    @endforelse
                </div>
            </div>

            <!-- Fact of the day -->
            <div class="rounded-lg bg-red-50 p-5 text-sm text-red-900">
                <p class="font-semibold">{{ __('Did you know?') }}</p>
                <p class="mt-1">{{ \App\Support\Insights::dailyFact() }}</p>
            </div>
        </div>
    </div>
</x-app-layout>
