<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Settings') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('admin.settings.update') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Stock levels') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Total available units of one blood type. At or below the limit, that type is shown with the level.') }}</p>
                </div>

                @foreach ([
                    'stock_critical' => __('Critical: at or below'),
                    'stock_low' => __('Low: at or below'),
                    'stock_moderate' => __('Moderate: at or below (above this is sufficient)'),
                ] as $key => $label)
                    <div>
                        <x-input-label :for="$key" :value="$label" />
                        <x-text-input :id="$key" :name="$key" type="number" min="0" max="1000" class="mt-1 block w-32" :value="old($key, $limits[$key])" required />
                        <x-input-error :messages="$errors->get($key)" class="mt-2" />
                    </div>
                @endforeach

                <p class="text-xs text-gray-500">{{ __('Donor eligibility rules (age, weight, waiting time) are fixed for patient safety and cannot be changed here.') }}</p>

                <x-primary-button>{{ __('Save') }}</x-primary-button>
            </form>
        </div>
    </div>
</x-app-layout>
