<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Find Donors') }}</h2>
            <a href="{{ route('admin.requests.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">{{ __('← Back to requests') }}</a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <!-- The request -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-sm text-gray-500">{{ __('Blood needed') }}</p>
                    <p class="text-3xl font-bold text-red-700">{{ $bloodRequest->requested_blood_type }}</p>
                    <p class="text-sm text-gray-700">
                        {{ trans_choice(':count unit|:count units', $bloodRequest->units_needed) }}
                        · {{ ucfirst($bloodRequest->urgency) }}
                        @if ($bloodRequest->patient_note) · {{ $bloodRequest->patient_note }} @endif
                    </p>
                </div>
                <div class="sm:text-right text-sm">
                    <p class="text-gray-500">{{ __('In stock') }}</p>
                    <p class="text-2xl font-semibold {{ $stock >= $bloodRequest->units_needed ? 'text-green-700' : 'text-red-700' }}">{{ $stock }}</p>
                </div>
            </div>

            <!-- Matches -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Donors who can give today') }}</h3>
                <p class="mt-1 text-xs text-gray-500">{{ __('Compatible blood type, active account and eligible today. Best candidates first: same blood type, then the rarer fits, then whoever has rested longest.') }}</p>

                @php
                    $newCount = $matches->reject(fn ($match) => in_array($match->donor->id, $notifiedIds, true))->count();
                @endphp

                @if ($matches->isNotEmpty())
                    <form method="POST" action="{{ route('admin.requests.notify', $bloodRequest) }}" class="mt-4 flex flex-wrap items-center gap-3">
                        @csrf
                        <x-primary-button :disabled="$newCount === 0">
                            {{ __('Notify these donors') }} ({{ $newCount }})
                        </x-primary-button>
                        <span class="text-xs text-gray-500">
                            @if ($newCount === 0)
                                {{ __('Every matched donor has already been notified.') }}
                            @else
                                {{ __('Sends an urgent in-app message. Patient details are never shared.') }}
                            @endif
                        </span>
                    </form>
                @endif

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="py-2 pe-4">#</th>
                                <th class="py-2 pe-4">{{ __('Donor') }}</th>
                                <th class="py-2 pe-4">{{ __('Blood type') }}</th>
                                <th class="py-2 pe-4">{{ __('Contact') }}</th>
                                <th class="py-2 pe-4">{{ __('Last donation') }}</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            @forelse ($matches as $match)
                                <tr>
                                    <td class="py-3 pe-4 text-gray-400">{{ $loop->iteration }}</td>
                                    <td class="py-3 pe-4">
                                        <a href="{{ route('admin.donors.show', $match->donor) }}" class="font-medium text-indigo-700 hover:underline">{{ $match->donor->name }}</a>
                                        @if (in_array($match->donor->id, $notifiedIds, true))
                                            <span class="ms-1 text-xs text-gray-500">✓ {{ __('notified') }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pe-4">
                                        <span class="inline-block rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $match->donor->blood_type }}</span>
                                        @if ($match->exactType)
                                            <span class="ms-1 text-xs text-green-700">{{ __('same type') }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pe-4 whitespace-nowrap">
                                        @if ($match->donor->contact_number)
                                            <a href="tel:{{ $match->donor->contact_number }}" class="text-indigo-700 hover:underline">{{ $match->donor->contact_number }}</a>
                                        @else
                                            <span class="text-gray-400">{{ $match->donor->email }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pe-4 whitespace-nowrap">
                                        @if ($match->daysSinceLastDonation() === null)
                                            {{ __('Never') }}
                                        @else
                                            {{ __(':days days ago', ['days' => $match->daysSinceLastDonation()]) }}
                                        @endif
                                    </td>
                                    <td class="py-3 text-right">
                                        <a href="{{ route('admin.donations.create', ['donor' => $match->donor->id]) }}" class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">{{ __('Log donation') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-gray-500">{{ __('No eligible donors match this request right now.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Compatible but not eligible -->
            @if ($ineligible->isNotEmpty())
                <details class="bg-white shadow-sm sm:rounded-lg p-6">
                    <summary class="cursor-pointer text-sm font-medium text-gray-700">
                        {{ trans_choice(':count compatible donor is not eligible today|:count compatible donors are not eligible today', $ineligible->count()) }}
                    </summary>
                    <ul class="mt-3 space-y-2 text-sm text-gray-600">
                        @foreach ($ineligible as $match)
                            <li>
                                <a href="{{ route('admin.donors.show', $match->donor) }}" class="font-medium text-indigo-700 hover:underline">{{ $match->donor->name }}</a>
                                ({{ $match->donor->blood_type }}): {{ $match->eligibility->reason }}
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </div>
    </div>
</x-app-layout>
