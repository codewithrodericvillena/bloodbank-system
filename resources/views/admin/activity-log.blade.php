<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Activity Log') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('When') }}</th>
                            <th class="px-4 py-3">{{ __('Admin') }}</th>
                            <th class="px-4 py-3">{{ __('Action') }}</th>
                            <th class="px-4 py-3">{{ __('Target') }}</th>
                            <th class="px-4 py-3">{{ __('IP') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($logs as $log)
                            <tr>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-500">{{ $log->created_at->format('M j, Y g:i A') }}</td>
                                <td class="px-4 py-3">{{ $log->user?->name ?? __('(deleted user)') }}</td>
                                <td class="px-4 py-3">
                                    {{ str($log->action)->after('admin.')->replace('.', ' › ') }}
                                    @if ($log->detail)
                                        <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">{{ $log->detail }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-gray-500">/{{ $log->target }}</td>
                                <td class="px-4 py-3 text-gray-500">{{ $log->ip_address }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">{{ __('Nothing recorded yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $logs->links() }}
        </div>
    </div>
</x-app-layout>
