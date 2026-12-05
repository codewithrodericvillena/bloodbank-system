@php
    $badge = [
        'pending' => 'bg-amber-50 text-amber-700',
        'confirmed' => 'bg-green-50 text-green-700',
        'completed' => 'bg-gray-100 text-gray-600',
        'cancelled' => 'bg-red-50 text-red-700',
        'no_show' => 'bg-red-50 text-red-700',
    ];
    $actionLabels = ['confirmed' => __('Confirm'), 'no_show' => __('No-show'), 'cancelled' => __('Cancel')];
    $actionConfirm = [
        'no_show' => __('Mark this donor as a no-show? This cannot be undone.'),
        'cancelled' => __('Cancel this appointment? This cannot be undone.'),
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Appointments') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            @if ($errors->has('status'))
                <div class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('status') }}</div>
            @endif

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.appointments.index') }}" class="bg-white shadow-sm sm:rounded-lg p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 sm:items-end">
                <div>
                    <x-input-label for="search" :value="__('Donor')" />
                    <x-text-input id="search" name="search" type="search" class="mt-1 block w-full" :value="$filters['search'] ?? ''" placeholder="{{ __('Name, email or contact') }}" />
                </div>
                <div>
                    <x-input-label for="drive" :value="__('Blood drive')" />
                    <select id="drive" name="drive" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="">{{ __('All drives') }}</option>
                        @foreach ($drives as $drive)
                            <option value="{{ $drive->id }}" @selected((int) ($filters['drive'] ?? 0) === $drive->id)>{{ $drive->drive_date->format('M j, Y') }} · {{ $drive->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="status" :value="__('Status')" />
                    <select id="status" name="status" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach (\App\Models\Appointment::STATUSES as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <x-primary-button>{{ __('Filter') }}</x-primary-button>
                    @if (! empty($filters['search']) || ! empty($filters['drive']) || ! empty($filters['status']))
                        <a href="{{ route('admin.appointments.index') }}" class="inline-flex items-center px-4 py-2 text-sm text-gray-600 underline hover:text-gray-900">{{ __('Clear') }}</a>
                    @endif
                </div>
            </form>

            <!-- Appointments -->
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Donor') }}</th>
                            <th class="px-4 py-3">{{ __('Blood type') }}</th>
                            <th class="px-4 py-3">{{ __('Drive') }}</th>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse ($appointments as $appointment)
                            <tr>
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.donors.show', $appointment->donor) }}" class="font-medium text-indigo-700 hover:underline">{{ $appointment->donor->name }}</a>
                                    <div class="text-xs text-gray-500">{{ $appointment->donor->contact_number ?? $appointment->donor->email }}</div>
                                </td>
                                <td class="px-4 py-3"><span class="inline-block rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $appointment->donor->blood_type }}</span></td>
                                <td class="px-4 py-3">{{ $appointment->drive->title }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $appointment->drive->drive_date->format('M j, Y') }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $badge[$appointment->status] }}">{{ ucfirst(str_replace('_', ' ', $appointment->status)) }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        @if ($appointment->canLogDonation())
                                            <a href="{{ route('admin.donations.create', ['appointment' => $appointment->id]) }}" class="rounded bg-red-700 px-2 py-1 text-xs font-medium text-white hover:bg-red-600">{{ __('Log donation') }}</a>
                                        @endif

                                        @forelse ($appointment->allowedStatuses() as $next)
                                            <form method="POST" action="{{ route('admin.appointments.status', $appointment) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $next }}">
                                                <button type="submit"
                                                        class="rounded border px-2 py-1 text-xs {{ $next === 'confirmed' ? 'border-green-300 text-green-700 hover:bg-green-50' : 'border-red-300 text-red-700 hover:bg-red-50' }}"
                                                        @if (isset($actionConfirm[$next])) data-confirm="{{ $actionConfirm[$next] }}" @endif>
                                                    {{ $actionLabels[$next] }}
                                                </button>
                                            </form>
                                        @empty
                                            <span class="text-gray-400">—</span>
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">{{ __('No appointments found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $appointments->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
