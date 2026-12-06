<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Donation History') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Totals -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">{{ __('Donations') }}</p>
                    <p class="mt-1 text-3xl font-semibold text-red-700">{{ $count }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">{{ __('Total donated') }}</p>
                    <p class="mt-1 text-3xl font-semibold text-red-700">{{ number_format($totalMl) }} <span class="text-base font-normal text-gray-500">ml</span></p>
                </div>
            </div>

            <!-- Timeline -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Your Donations') }}</h3>

                <div class="mt-4 divide-y divide-gray-100">
                    @forelse ($donations as $donation)
                        <div class="py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <div>
                                <p class="font-medium text-gray-900">{{ $donation->donation_date->format('F j, Y') }}</p>
                                <p class="text-sm text-gray-500">
                                    @if ($donation->appointment)
                                        {{ $donation->appointment->drive->title }} · {{ $donation->appointment->drive->location }}
                                    @else
                                        {{ __('Walk-in donation') }}
                                    @endif
                                </p>
                                @if ($donation->notes)
                                    <p class="mt-1 text-sm text-gray-600">{{ $donation->notes }}</p>
                                @endif
                            </div>
                            <div class="text-sm sm:text-right">
                                <p class="font-semibold text-gray-700">{{ number_format($donation->volume_ml) }} ml</p>
                                <a href="{{ route('certificate', $donation) }}" class="text-indigo-700 underline">{{ __('Certificate') }}</a>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center">
                            <p class="text-gray-500">{{ __('You have not donated yet.') }}</p>
                            <a href="{{ route('appointments.index') }}" class="mt-2 inline-block text-sm text-indigo-700 underline">{{ __('Book your first donation') }}</a>
                        </div>
                    @endforelse
                </div>
            </div>

            <div>
                {{ $donations->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
