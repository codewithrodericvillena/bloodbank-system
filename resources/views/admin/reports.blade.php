<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Reports') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <p class="text-sm text-gray-600">{{ __('Download data as CSV (opens in Excel). Exports are recorded in the activity log. Medical screening answers and addresses are not included.') }}</p>

            @foreach ([
                'donors' => [__('Donors'), __('Name, email, contact, blood type, status, last donation')],
                'inventory' => [__('Blood inventory'), __('Every blood unit with type, dates and status')],
                'donations' => [__('Donations'), __('Every recorded donation, newest first')],
            ] as $report => [$title, $text])
                <form method="POST" action="{{ route('admin.reports.export', $report) }}" class="flex items-center justify-between gap-4 bg-white shadow-sm sm:rounded-lg p-5">
                    @csrf
                    <div>
                        <p class="font-medium text-gray-900">{{ $title }}</p>
                        <p class="text-sm text-gray-500">{{ $text }}</p>
                    </div>
                    <x-secondary-button type="submit">{{ __('Download CSV') }}</x-secondary-button>
                </form>
            @endforeach
        </div>
    </div>
</x-app-layout>
