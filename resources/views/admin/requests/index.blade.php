@php
    $urgencyBadge = [
        'critical' => 'bg-red-100 text-red-800',
        'moderate' => 'bg-amber-50 text-amber-700',
        'low' => 'bg-sky-50 text-sky-700',
    ];
    $statusBadge = [
        'open' => 'bg-green-50 text-green-700',
        'fulfilled' => 'bg-gray-100 text-gray-600',
        'cancelled' => 'bg-gray-100 text-gray-500',
    ];
    $actionLabels = ['fulfilled' => __('Mark fulfilled'), 'cancelled' => __('Cancel')];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Blood Requests') }}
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

            <!-- New request -->
            <details class="bg-white shadow-sm sm:rounded-lg p-6" {{ $errors->hasAny(['requested_blood_type', 'units_needed', 'urgency', 'patient_note']) ? 'open' : '' }}>
                <summary class="cursor-pointer text-lg font-medium text-gray-900">{{ __('New blood request') }}</summary>

                <form method="POST" action="{{ route('admin.requests.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @csrf

                    <div>
                        <x-input-label for="requested_blood_type" :value="__('Blood type needed')" />
                        <select id="requested_blood_type" name="requested_blood_type" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @foreach (\App\Models\BloodUnit::BLOOD_TYPES as $type)
                                <option value="{{ $type }}" @selected(old('requested_blood_type') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('requested_blood_type')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="units_needed" :value="__('Units needed')" />
                        <x-text-input id="units_needed" name="units_needed" type="number" min="1" max="50" class="mt-1 block w-full" :value="old('units_needed', 1)" required />
                        <x-input-error :messages="$errors->get('units_needed')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="urgency" :value="__('Urgency')" />
                        <select id="urgency" name="urgency" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @foreach (\App\Models\BloodRequest::URGENCIES as $urgency)
                                <option value="{{ $urgency }}" @selected(old('urgency', 'moderate') === $urgency)>{{ ucfirst($urgency) }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('urgency')" class="mt-2" />
                    </div>

                    <div class="sm:col-span-3">
                        <x-input-label for="patient_note" :value="__('Note (patient, ward, hospital...)')" />
                        <x-text-input id="patient_note" name="patient_note" type="text" class="mt-1 block w-full" :value="old('patient_note')" />
                        <x-input-error :messages="$errors->get('patient_note')" class="mt-2" />
                    </div>

                    <div class="sm:col-span-3">
                        <x-primary-button>{{ __('Record request') }}</x-primary-button>
                    </div>
                </form>
            </details>

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.requests.index') }}" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-col sm:flex-row gap-3 sm:items-end">
                <div>
                    <x-input-label for="filter_status" :value="__('Status')" />
                    <select id="filter_status" name="status" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach (\App\Models\BloodRequest::STATUSES as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="filter_urgency" :value="__('Urgency')" />
                    <select id="filter_urgency" name="urgency" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach (\App\Models\BloodRequest::URGENCIES as $urgency)
                            <option value="{{ $urgency }}" @selected(($filters['urgency'] ?? '') === $urgency)>{{ ucfirst($urgency) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <x-primary-button>{{ __('Filter') }}</x-primary-button>
                    @if (! empty($filters['status']) || ! empty($filters['urgency']))
                        <a href="{{ route('admin.requests.index') }}" class="inline-flex items-center px-4 py-2 text-sm text-gray-600 underline hover:text-gray-900">{{ __('Clear') }}</a>
                    @endif
                </div>
            </form>

            <!-- Requests -->
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Urgency') }}</th>
                            <th class="px-4 py-3">{{ __('Blood type') }}</th>
                            <th class="px-4 py-3">{{ __('Needed') }}</th>
                            <th class="px-4 py-3">{{ __('In stock') }}</th>
                            <th class="px-4 py-3">{{ __('Note') }}</th>
                            <th class="px-4 py-3">{{ __('Requested') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse ($requests as $bloodRequest)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $urgencyBadge[$bloodRequest->urgency] }}">{{ ucfirst($bloodRequest->urgency) }}</span>
                                </td>
                                <td class="px-4 py-3"><span class="inline-block rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $bloodRequest->requested_blood_type }}</span></td>
                                <td class="px-4 py-3">{{ trans_choice(':count unit|:count units', $bloodRequest->units_needed) }}</td>
                                <td class="px-4 py-3">
                                    <span class="{{ ($stock[$bloodRequest->requested_blood_type] ?? 0) >= $bloodRequest->units_needed ? 'text-green-700' : 'text-red-700' }}">
                                        {{ (int) ($stock[$bloodRequest->requested_blood_type] ?? 0) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">{{ $bloodRequest->patient_note ?? '—' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    {{ $bloodRequest->created_at->format('M j, g:i A') }}
                                    @if ($bloodRequest->requester)
                                        <div class="text-xs text-gray-500">{{ $bloodRequest->requester->name }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusBadge[$bloodRequest->status] }}">{{ ucfirst($bloodRequest->status) }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        @if ($bloodRequest->status === 'open')
                                            <a href="{{ route('admin.requests.donors', $bloodRequest) }}" class="rounded bg-red-700 px-2 py-1 text-xs font-medium text-white hover:bg-red-600">{{ __('Find donors') }}</a>
                                        @endif

                                        @forelse ($bloodRequest->allowedStatuses() as $next)
                                            <form method="POST" action="{{ route('admin.requests.status', $bloodRequest) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $next }}">
                                                <button type="submit"
                                                        class="rounded border px-2 py-1 text-xs {{ $next === 'fulfilled' ? 'border-green-300 text-green-700 hover:bg-green-50' : 'border-red-300 text-red-700 hover:bg-red-50' }}"
                                                        @if ($next === 'cancelled') data-confirm="{{ __('Cancel this blood request?') }}" @endif>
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
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500">{{ __('No blood requests found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $requests->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
