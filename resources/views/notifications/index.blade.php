@php
    $urgencyBadge = [
        'critical' => 'bg-red-100 text-red-800',
        'moderate' => 'bg-amber-50 text-amber-700',
        'low' => 'bg-sky-50 text-sky-700',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Messages') }}</h2>

            @if (Auth::user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="text-sm text-indigo-700 underline hover:text-indigo-900">{{ __('Mark all as read') }}</button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">

            @if (session('status'))
                <div class="rounded-md bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            @forelse ($notifications as $notification)
                <div class="bg-white shadow-sm sm:rounded-lg p-5 {{ $notification->read_at ? '' : 'border-l-4 border-red-500' }}">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            @if (isset($notification->data['urgency']))
                                <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $urgencyBadge[$notification->data['urgency']] ?? '' }}">{{ ucfirst($notification->data['urgency']) }}</span>
                            @endif
                            <p class="mt-1 {{ $notification->read_at ? 'text-gray-600' : 'font-medium text-gray-900' }}">{{ $notification->data['message'] ?? '' }}</p>
                            <p class="mt-1 text-xs text-gray-500">{{ $notification->created_at->diffForHumans() }}</p>
                        </div>

                        @unless ($notification->read_at)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="whitespace-nowrap text-xs text-gray-500 underline hover:text-gray-800">{{ __('Mark as read') }}</button>
                            </form>
                        @endunless
                    </div>

                    @if (isset($notification->data['blood_request_id']))
                        <a href="{{ route('appointments.index') }}" class="mt-3 inline-block rounded bg-red-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-600">{{ __('Book a donation') }}</a>
                    @endif
                </div>
            @empty
                <div class="bg-white shadow-sm sm:rounded-lg p-10 text-center text-gray-500">
                    {{ __('No messages yet. When the clinic urgently needs your blood type, you will see it here.') }}
                </div>
            @endforelse

            <div>
                {{ $notifications->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
