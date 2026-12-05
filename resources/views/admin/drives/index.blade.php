@php
    $badge = [
        'upcoming' => 'bg-sky-50 text-sky-700',
        'ongoing' => 'bg-green-50 text-green-700',
        'completed' => 'bg-gray-100 text-gray-600',
        'cancelled' => 'bg-red-50 text-red-700',
    ];
    $actionLabels = ['ongoing' => __('Start'), 'completed' => __('Complete'), 'cancelled' => __('Cancel drive')];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Blood Drives') }}</h2>
            <a href="{{ route('admin.drives.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                {{ __('New drive') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            @if ($errors->has('status'))
                <div class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first('status') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Title') }}</th>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3">{{ __('Time') }}</th>
                            <th class="px-4 py-3">{{ __('Location') }}</th>
                            <th class="px-4 py-3">{{ __('Slots') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        @forelse ($drives as $drive)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $drive->title }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $drive->drive_date->format('M j, Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $drive->timeRange() }}</td>
                                <td class="px-4 py-3">{{ $drive->location }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ __(':booked of :total booked', ['booked' => $drive->active_appointments_count, 'total' => $drive->slots_available]) }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $badge[$drive->status] }}">{{ ucfirst($drive->status) }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($drive->isEditable())
                                            <a href="{{ route('admin.drives.edit', $drive) }}" class="rounded border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-50">{{ __('Edit') }}</a>
                                        @endif

                                        @php
                                            // Tell the admin how many donors the cancellation will affect.
                                            $cancelWarning = $drive->active_appointments_count > 0
                                                ? trans_choice('Cancel this blood drive? :count booked donor will be cancelled too. This cannot be undone.|Cancel this blood drive? :count booked donors will be cancelled too. This cannot be undone.', $drive->active_appointments_count)
                                                : __('Cancel this blood drive? This cannot be undone.');
                                        @endphp

                                        @forelse ($drive->allowedStatuses() as $next)
                                            <form method="POST" action="{{ route('admin.drives.status', $drive) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $next }}">
                                                <button type="submit"
                                                        class="rounded border px-2 py-1 text-xs {{ $next === 'cancelled' ? 'border-red-300 text-red-700 hover:bg-red-50' : 'border-gray-300 text-gray-700 hover:bg-gray-50' }}"
                                                        @if ($next === 'cancelled') data-confirm="{{ $cancelWarning }}" @endif>
                                                    {{ $actionLabels[$next] }}
                                                </button>
                                            </form>
                                        @empty
                                            @unless ($drive->isEditable())
                                                <span class="text-gray-400">—</span>
                                            @endunless
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-gray-500">{{ __('No blood drives yet.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $drives->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
