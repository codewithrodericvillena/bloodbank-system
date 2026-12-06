<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $message->subject }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="text-sm text-gray-500">
                    {{ $message->name }} &lt;<a href="mailto:{{ $message->email }}" class="text-indigo-600 hover:underline">{{ $message->email }}</a>&gt;
                    &middot; {{ $message->created_at->format('M j, Y g:i A') }}
                </div>

                <p class="mt-4 whitespace-pre-line text-gray-900">{{ $message->message }}</p>
            </div>

            <div class="flex items-center gap-4">
                <a href="{{ route('admin.messages.index') }}" class="text-sm text-gray-600 hover:underline">&larr; {{ __('Back to messages') }}</a>

                <form method="POST" action="{{ route('admin.messages.unread', $message) }}">
                    @csrf
                    @method('PATCH')
                    <x-secondary-button type="submit">{{ __('Mark as unread') }}</x-secondary-button>
                </form>

                <form method="POST" action="{{ route('admin.messages.destroy', $message) }}">
                    @csrf
                    @method('DELETE')
                    <x-danger-button data-confirm="{{ __('Delete this message?') }}">{{ __('Delete') }}</x-danger-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
