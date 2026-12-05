@php
    $levelStyles = [
        'critical' => ['label' => 'Critical', 'card' => 'border-red-300 bg-red-50', 'text' => 'text-red-700'],
        'low' => ['label' => 'Low', 'card' => 'border-amber-300 bg-amber-50', 'text' => 'text-amber-700'],
        'moderate' => ['label' => 'Moderate', 'card' => 'border-sky-200 bg-sky-50', 'text' => 'text-sky-700'],
        'sufficient' => ['label' => 'Sufficient', 'card' => 'border-green-200 bg-green-50', 'text' => 'text-green-700'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Blood Inventory') }}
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

            <!-- Stock per blood type -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                @foreach ($stock as $type => $info)
                    @php($style = $levelStyles[$info['level']])
                    <a href="{{ route('admin.inventory.index', ['blood_type' => $type, 'status' => 'available']) }}"
                       class="rounded-lg border p-4 {{ $style['card'] }} hover:shadow">
                        <div class="text-2xl font-bold text-gray-900">{{ $type }}</div>
                        <div class="mt-1 text-3xl font-semibold {{ $style['text'] }}">{{ $info['units'] }}</div>
                        <div class="text-xs uppercase tracking-wide {{ $style['text'] }}">{{ __($style['label']) }}</div>
                    </a>
                @endforeach
            </div>

            <!-- Add unit -->
            <details class="bg-white shadow-sm sm:rounded-lg p-6" {{ $errors->hasAny(['donor_id', 'blood_type', 'units_available', 'collection_date', 'notes']) ? 'open' : '' }}>
                <summary class="cursor-pointer text-lg font-medium text-gray-900">{{ __('Add blood unit') }}</summary>

                <form method="POST" action="{{ route('admin.inventory.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @csrf

                    <div class="sm:col-span-2">
                        <x-input-label for="donor_id" :value="__('Donor')" />
                        <select id="donor_id" name="donor_id" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            <option value="">-- Select donor --</option>
                            @foreach ($donors as $donor)
                                <option value="{{ $donor->id }}" @selected((int) old('donor_id') === $donor->id)>{{ $donor->name }} ({{ $donor->blood_type }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('donor_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="unit_blood_type" :value="__('Blood Type')" />
                        <select id="unit_blood_type" name="blood_type" required class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                            @foreach (\App\Models\BloodUnit::BLOOD_TYPES as $type)
                                <option value="{{ $type }}" @selected(old('blood_type') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('blood_type')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="units_available" :value="__('Units')" />
                        <x-text-input id="units_available" name="units_available" type="number" min="1" max="10" class="mt-1 block w-full" :value="old('units_available', 1)" required />
                        <x-input-error :messages="$errors->get('units_available')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="collection_date" :value="__('Collection Date')" />
                        <x-text-input id="collection_date" name="collection_date" type="date" max="{{ today()->format('Y-m-d') }}" class="mt-1 block w-full" :value="old('collection_date', today()->format('Y-m-d'))" required />
                        <p class="mt-1 text-xs text-gray-500">{{ __('Expires :days days after collection.', ['days' => \App\Models\BloodUnit::SHELF_LIFE_DAYS]) }}</p>
                        <x-input-error :messages="$errors->get('collection_date')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="notes" :value="__('Notes (optional)')" />
                        <x-text-input id="notes" name="notes" type="text" class="mt-1 block w-full" :value="old('notes')" />
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-primary-button>{{ __('Add unit') }}</x-primary-button>
                    </div>
                </form>
            </details>

            <!-- Filters -->
            <form method="GET" action="{{ route('admin.inventory.index') }}" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-col sm:flex-row gap-3 sm:items-end">
                <div>
                    <x-input-label for="filter_blood_type" :value="__('Blood Type')" />
                    <select id="filter_blood_type" name="blood_type" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach (\App\Models\BloodUnit::BLOOD_TYPES as $type)
                            <option value="{{ $type }}" @selected(($filters['blood_type'] ?? '') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="filter_status" :value="__('Status')" />
                    <select id="filter_status" name="status" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach (\App\Models\BloodUnit::STATUSES as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <x-primary-button>{{ __('Filter') }}</x-primary-button>
                    @if (! empty($filters['blood_type']) || ! empty($filters['status']))
                        <a href="{{ route('admin.inventory.index') }}" class="inline-flex items-center px-4 py-2 text-sm text-gray-600 underline hover:text-gray-900">{{ __('Clear') }}</a>
                    @endif
                </div>
            </form>

            <!-- Units table -->
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Blood Type') }}</th>
                            <th class="px-4 py-3">{{ __('Units') }}</th>
                            <th class="px-4 py-3">{{ __('Donor') }}</th>
                            <th class="px-4 py-3">{{ __('Collected') }}</th>
                            <th class="px-4 py-3">{{ __('Expires') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse ($units as $unit)
                            @php($days = $unit->daysUntilExpiry())
                            <tr>
                                <td class="px-4 py-3"><span class="inline-block rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $unit->blood_type }}</span></td>
                                <td class="px-4 py-3">{{ $unit->units_available }}</td>
                                <td class="px-4 py-3">{{ $unit->donor->name }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $unit->collection_date->format('M j, Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    {{ $unit->expiration_date->format('M j, Y') }}
                                    @if (in_array($unit->status, ['available', 'reserved'], true))
                                        @if ($days < 0)
                                            <span class="ms-1 text-xs text-red-600">({{ __('expired') }})</span>
                                        @elseif ($days === 0)
                                            <span class="ms-1 text-xs text-amber-600">({{ __('expires today') }})</span>
                                        @elseif ($days <= 7)
                                            <span class="ms-1 text-xs text-amber-600">({{ trans_choice(':count day left|:count days left', $days) }})</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ ucfirst($unit->status) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        @forelse ($unit->allowedStatuses() as $next)
                                            <form method="POST" action="{{ route('admin.inventory.status', $unit) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $next }}">
                                                <button type="submit"
                                                        class="rounded border px-2 py-1 text-xs {{ $next === 'discarded' ? 'border-red-300 text-red-700 hover:bg-red-50' : 'border-gray-300 text-gray-700 hover:bg-gray-50' }}"
                                                        @if ($next === 'discarded') data-confirm="{{ __('Discard this blood unit? This cannot be undone.') }}" @endif>
                                                    {{ ['available' => __('Release'), 'reserved' => __('Reserve'), 'used' => __('Mark used'), 'discarded' => __('Discard')][$next] }}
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
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ __('No blood units found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $units->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
