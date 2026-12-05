<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Donors') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Search & filter -->
            <form method="GET" action="{{ route('admin.donors.index') }}" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-col sm:flex-row gap-3 sm:items-end">
                <div class="flex-1">
                    <x-input-label for="search" :value="__('Search')" />
                    <x-text-input id="search" name="search" type="search" class="mt-1 block w-full" :value="$filters['search'] ?? ''" placeholder="{{ __('Name, email or contact number') }}" />
                </div>
                <div>
                    <x-input-label for="blood_type" :value="__('Blood Type')" />
                    <select id="blood_type" name="blood_type" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                        <option value="">{{ __('All') }}</option>
                        @foreach (\App\Models\User::BLOOD_TYPES as $type)
                            <option value="{{ $type }}" @selected(($filters['blood_type'] ?? '') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <x-primary-button>{{ __('Filter') }}</x-primary-button>
                    @if (! empty($filters['search']) || ! empty($filters['blood_type']))
                        <a href="{{ route('admin.donors.index') }}" class="inline-flex items-center px-4 py-2 text-sm text-gray-600 underline hover:text-gray-900">{{ __('Clear') }}</a>
                    @endif
                </div>
            </form>

            <!-- Donor table -->
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Name') }}</th>
                            <th class="px-4 py-3">{{ __('Email') }}</th>
                            <th class="px-4 py-3">{{ __('Contact') }}</th>
                            <th class="px-4 py-3">{{ __('Blood Type') }}</th>
                            <th class="px-4 py-3">{{ __('Age') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Registered') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse ($donors as $donor)
                            <tr>
                                <td class="px-4 py-3 font-medium">
                                    <a href="{{ route('admin.donors.show', $donor) }}" class="text-indigo-700 hover:underline">{{ $donor->name }}</a>
                                </td>
                                <td class="px-4 py-3">{{ $donor->email }}</td>
                                <td class="px-4 py-3">{{ $donor->contact_number ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-block rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $donor->blood_type }}</span>
                                </td>
                                <td class="px-4 py-3">{{ $donor->date_of_birth?->age ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($donor->status === 'active')
                                        <span class="text-green-700">{{ __('Active') }}</span>
                                    @else
                                        <span class="text-gray-400">{{ __('Deactivated') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $donor->created_at?->format('M j, Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ __('No donors found.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $donors->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
