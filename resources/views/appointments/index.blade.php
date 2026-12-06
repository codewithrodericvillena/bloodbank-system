@php
    $badge = [
        'pending' => 'bg-amber-50 text-amber-700',
        'confirmed' => 'bg-green-50 text-green-700',
        'completed' => 'bg-gray-100 text-gray-600',
        'cancelled' => 'bg-red-50 text-red-700',
        'no_show' => 'bg-red-50 text-red-700',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Appointments') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            @if ($errors->has('booking'))
                <div class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('booking') }}</div>
            @endif

            <!-- Book a drive -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Book a Donation') }}</h3>

                <div class="mt-4 divide-y divide-gray-100">
                    @forelse ($drives as $drive)
                        @php
                            $check = $eligibility[$drive->id];
                        @endphp
                        <div class="py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <p class="font-medium text-gray-900">{{ $drive->title }}</p>
                                <p class="text-sm text-gray-500">{{ $drive->drive_date->format('l, M j, Y') }} · {{ $drive->timeRange() }}</p>
                                <p class="text-sm text-gray-500">{{ $drive->location }}</p>
                                @if ($drive->description)
                                    <p class="mt-1 text-sm text-gray-600">{{ $drive->description }}</p>
                                @endif
                            </div>

                            <div class="sm:text-right">
                                @if (in_array($drive->id, $bookedDriveIds, true))
                                    <span class="inline-block rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">{{ __('✓ You are booked') }}</span>
                                @elseif ($drive->slotsLeft() === 0)
                                    <span class="inline-block rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">{{ __('Fully booked') }}</span>
                                @elseif ($check->eligible !== true)
                                    <p class="max-w-xs text-xs text-red-700">{{ __('Not eligible on this date:') }} {{ $check->reason }}</p>
                                @else
                                    <p class="mb-2 text-xs text-gray-500">{{ trans_choice(':count slot left|:count slots left', $drive->slotsLeft()) }}</p>
                                    <form method="POST" action="{{ route('appointments.store') }}">
                                        @csrf
                                        <input type="hidden" name="blood_drive_id" value="{{ $drive->id }}">
                                        <x-primary-button>{{ __('Book') }}</x-primary-button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-sm text-gray-500">{{ __('No blood drives are open for booking right now. Check back soon.') }}</p>
                    @endforelse
                </div>
            </div>

            <!-- My appointments -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">{{ __('My Appointments') }}</h3>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="py-2 pe-4">{{ __('Drive') }}</th>
                                <th class="py-2 pe-4">{{ __('Date') }}</th>
                                <th class="py-2 pe-4">{{ __('Time') }}</th>
                                <th class="py-2 pe-4">{{ __('Location') }}</th>
                                <th class="py-2 pe-4">{{ __('Status') }}</th>
                                <th class="py-2">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            @forelse ($appointments as $appointment)
                                <tr>
                                    <td class="py-3 pe-4 font-medium text-gray-900">{{ $appointment->drive->title }}</td>
                                    <td class="py-3 pe-4 whitespace-nowrap">{{ $appointment->drive->drive_date->format('M j, Y') }}</td>
                                    <td class="py-3 pe-4 whitespace-nowrap">{{ $appointment->drive->timeRange() }}</td>
                                    <td class="py-3 pe-4">{{ $appointment->drive->location }}</td>
                                    <td class="py-3 pe-4">
                                        <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $badge[$appointment->status] }}">{{ ucfirst(str_replace('_', ' ', $appointment->status)) }}</span>
                                        @if ($appointment->drive->status === 'cancelled')
                                            <span class="block mt-1 text-xs text-red-600">{{ __('This blood drive was cancelled by the clinic.') }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3">
                                        @if ($appointment->isChangeable())
                                            @php
                                                // Only drives this donor could really move to: open, with a free slot,
                                                // not already booked, and eligible on that date.
                                                $moveTo = $drives->filter(fn ($drive) => $drive->id !== $appointment->blood_drive_id
                                                    && $drive->slotsLeft() > 0
                                                    && ! in_array($drive->id, $bookedDriveIds, true)
                                                    && $eligibility[$drive->id]->eligible === true);
                                            @endphp

                                            <div class="flex flex-wrap items-center gap-2">
                                                <a href="{{ route('appointments.calendar', $appointment) }}" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-50">{{ __('Add to calendar') }}</a>

                                                <form method="POST" action="{{ route('appointments.cancel', $appointment) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50"
                                                            data-confirm="{{ __('Cancel this appointment?') }}">
                                                        {{ __('Cancel') }}
                                                    </button>
                                                </form>

                                                @if ($moveTo->isNotEmpty())
                                                    <form method="POST" action="{{ route('appointments.reschedule', $appointment) }}" class="flex items-center gap-1">
                                                        @csrf
                                                        @method('PATCH')
                                                        <select name="blood_drive_id" aria-label="{{ __('Move to another drive') }}" class="rounded-md border-gray-300 py-1 text-xs shadow-sm">
                                                            @foreach ($moveTo as $drive)
                                                                <option value="{{ $drive->id }}">{{ $drive->drive_date->format('M j') }} · {{ $drive->title }}</option>
                                                            @endforeach
                                                        </select>
                                                        <button type="submit" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-50">{{ __('Reschedule') }}</button>
                                                    </form>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6"class="py-6 text-center text-gray-500">{{ __('You have no appointments yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
