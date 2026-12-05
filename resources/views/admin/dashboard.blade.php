<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Admin Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <p>{{ __('Welcome, :name.', ['name' => Auth::user()->name]) }}</p>

                    <a href="{{ route('admin.donors.index') }}" class="mt-4 inline-flex items-center gap-2 rounded-md border border-gray-200 px-4 py-3 hover:bg-gray-50">
                        <span class="font-medium">{{ __('Donors') }}</span>
                        <span class="text-sm text-gray-500">{{ __(':count registered', ['count' => \App\Models\User::where('role', 'donor')->count()]) }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
