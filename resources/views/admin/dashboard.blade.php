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

                    @php
                        $insight = \App\Support\Insights::stock(\App\Models\BloodUnit::stockSummary());
                        $insightStyle = ['critical' => 'bg-red-50 text-red-900', 'warning' => 'bg-amber-50 text-amber-900', 'good' => 'bg-green-50 text-green-900'][$insight['tone']];
                    @endphp
                    <div class="mt-4 rounded-md p-4 text-sm {{ $insightStyle }}">
                        <p class="font-semibold">{{ $insight['headline'] }}</p>
                        <p class="mt-1">{{ $insight['detail'] }}</p>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-4">
                        <a href="{{ route('admin.donors.index') }}" class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-4 py-3 hover:bg-gray-50">
                            <span class="font-medium">{{ __('Donors') }}</span>
                            <span class="text-sm text-gray-500">{{ __(':count registered', ['count' => \App\Models\User::where('role', 'donor')->count()]) }}</span>
                        </a>

                        <a href="{{ route('admin.inventory.index') }}" class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-4 py-3 hover:bg-gray-50">
                            <span class="font-medium">{{ __('Blood Inventory') }}</span>
                            <span class="text-sm text-gray-500">{{ __(':count units available', ['count' => (int) \App\Models\BloodUnit::available()->sum('units_available')]) }}</span>
                        </a>

                        <a href="{{ route('admin.drives.index') }}" class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-4 py-3 hover:bg-gray-50">
                            <span class="font-medium">{{ __('Blood Drives') }}</span>
                            <span class="text-sm text-gray-500">{{ __(':count upcoming', ['count' => \App\Models\BloodDrive::where('status', 'upcoming')->count()]) }}</span>
                        </a>

                        <a href="{{ route('admin.requests.index', ['status' => 'open']) }}" class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-4 py-3 hover:bg-gray-50">
                            <span class="font-medium">{{ __('Blood Requests') }}</span>
                            <span class="text-sm text-gray-500">{{ __(':count open', ['count' => \App\Models\BloodRequest::open()->count()]) }}</span>
                            @if (($critical = \App\Models\BloodRequest::open()->where('urgency', 'critical')->count()) > 0)
                                <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ __(':count critical', ['count' => $critical]) }}</span>
                            @endif
                        </a>

                        <a href="{{ route('admin.appointments.index', ['status' => 'pending']) }}" class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-4 py-3 hover:bg-gray-50">
                            <span class="font-medium">{{ __('Appointments') }}</span>
                            <span class="text-sm text-gray-500">{{ __(':count pending', ['count' => \App\Models\Appointment::where('status', 'pending')->count()]) }}</span>
                        </a>

                        <a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}" class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-4 py-3 hover:bg-gray-50">
                            <span class="font-medium">{{ __('Messages') }}</span>
                            <span class="text-sm text-gray-500">{{ __(':count unread', ['count' => \App\Models\ContactMessage::whereNull('read_at')->count()]) }}</span>
                        </a>

                        <a href="{{ route('admin.settings.edit') }}" class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-4 py-3 hover:bg-gray-50">
                            <span class="font-medium">{{ __('Settings') }}</span>
                        </a>

                        <a href="{{ route('admin.reports.index') }}" class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-4 py-3 hover:bg-gray-50">
                            <span class="font-medium">{{ __('Reports') }}</span>
                        </a>

                        <a href="{{ route('admin.activity-log') }}" class="inline-flex items-center gap-2 rounded-md border border-gray-200 px-4 py-3 hover:bg-gray-50">
                            <span class="font-medium">{{ __('Activity Log') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
