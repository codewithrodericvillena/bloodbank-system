<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Messages') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <div class="flex gap-4 text-sm">
                <a href="{{ route('admin.messages.index') }}" class="{{ $unreadOnly ? 'text-gray-500' : 'font-semibold text-gray-900' }}">{{ __('All') }}</a>
                <a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}" class="{{ $unreadOnly ? 'font-semibold text-gray-900' : 'text-gray-500' }}">{{ __('Unread (:count)', ['count' => $unreadCount]) }}</a>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg divide-y divide-gray-100">
                @forelse ($messages as $message)
                    <a href="{{ route('admin.messages.show', $message) }}" class="flex items-center justify-between gap-4 px-6 py-4 hover:bg-gray-50">
                        <div class="min-w-0">
                            <div class="{{ $message->isRead() ? 'text-gray-700' : 'font-semibold text-gray-900' }} truncate">{{ $message->subject }}</div>
                            <div class="text-sm text-gray-500 truncate">{{ $message->name }} &middot; {{ $message->email }}</div>
                        </div>
                        <div class="shrink-0 text-xs text-gray-500">{{ $message->created_at->diffForHumans() }}</div>
                    </a>
                @empty
                    <p class="px-6 py-8 text-center text-gray-500">{{ __('No messages yet.') }}</p>
                @endforelse
            </div>

            {{ $messages->links() }}
        </div>
    </div>
</x-app-layout>
