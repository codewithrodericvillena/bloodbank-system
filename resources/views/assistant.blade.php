<x-public-layout>
    <div class="max-w-2xl mx-auto px-4 sm:px-6 py-12">
        <h1 class="text-3xl font-bold text-gray-900">{{ __('Ask the blood bank') }}</h1>
        <p class="mt-2 text-gray-600">{{ __('Ask about eligibility, blood types, preparing for a donation, or the next blood drive. For medical decisions, clinic staff have the final word.') }}</p>

        <div class="mt-6 space-y-6">
            @forelse ($chat as $exchange)
                <div @if ($loop->last) id="latest" @endif class="space-y-3">
                    <div class="flex justify-end">
                        <p class="max-w-[85%] rounded-lg bg-red-700 px-4 py-2 text-white">{{ $exchange['question'] }}</p>
                    </div>
                    <div class="max-w-[85%] rounded-lg bg-white px-4 py-3 shadow-sm text-gray-800">
                        {{-- Escape first, then turn **bold** into <strong>: safe, the text is never trusted as HTML. --}}
                        <p>{!! nl2br(preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($exchange['reply']['answer']))) !!}</p>

                        @if (isset($exchange['reply']['action']))
                            <a href="{{ $exchange['reply']['action']['url'] }}" class="mt-3 inline-block rounded-md bg-red-700 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-600">{{ $exchange['reply']['action']['label'] }}</a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="rounded-lg bg-white px-4 py-3 shadow-sm text-gray-600">{{ __('Hello! Type a question below, or tap one of the suggestions.') }}</p>
            @endforelse
        </div>

        @php
            $suggestions = $chat === []
                ? [__('Am I eligible to donate?'), __('When is the next blood drive?'), __('How should I prepare for donation?'), __('Can O+ give to A-?')]
                : end($chat)['reply']['suggestions'];
        @endphp

        <form method="POST" action="{{ route('assistant.ask') }}" class="mt-6 space-y-3">
            @csrf

            @if ($suggestions)
                <div class="flex flex-wrap gap-2">
                    @foreach ($suggestions as $suggestion)
                        <button type="submit" name="message" value="{{ $suggestion }}" formnovalidate class="rounded-full border border-red-200 bg-white px-3 py-1 text-sm text-red-700 hover:bg-red-50">{{ $suggestion }}</button>
                    @endforeach
                </div>
            @endif

            <div class="flex gap-2">
                <x-text-input name="message" type="text" class="block w-full" maxlength="500" :placeholder="__('Type your question...')" required autofocus />
                <x-primary-button>{{ __('Send') }}</x-primary-button>
            </div>
            <x-input-error :messages="$errors->get('message')" />
        </form>

        @if ($chat !== [])
            <form method="POST" action="{{ route('assistant.clear') }}" class="mt-4">
                @csrf
                <button type="submit" class="text-sm text-gray-500 underline hover:text-gray-700">{{ __('Clear conversation') }}</button>
            </form>
        @endif
    </div>
</x-public-layout>