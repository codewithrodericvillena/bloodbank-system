@php
    $levels = [
        'critical' => ['label' => __('Critical'), 'card' => 'border-red-300 bg-red-50', 'text' => 'text-red-700'],
        'low' => ['label' => __('Low'), 'card' => 'border-amber-300 bg-amber-50', 'text' => 'text-amber-700'],
        'moderate' => ['label' => __('Moderate'), 'card' => 'border-sky-200 bg-sky-50', 'text' => 'text-sky-700'],
        'sufficient' => ['label' => __('Sufficient'), 'card' => 'border-green-200 bg-green-50', 'text' => 'text-green-700'],
    ];
@endphp

<x-public-layout>
    <!-- Hero -->
    <section class="bg-gradient-to-br from-red-800 to-red-600 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
            <h1 class="text-4xl sm:text-5xl font-bold tracking-tight">{{ __('Give blood. Save lives.') }}</h1>
            <p class="mt-4 max-w-2xl text-lg text-red-50">
                {{ __('Register as a donor, check whether you can donate today, and book a slot at the next blood drive in a few clicks.') }}
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
                @auth
                    <a href="{{ route('appointments.index') }}" class="rounded-md bg-white px-5 py-3 font-semibold text-red-700 hover:bg-red-50">{{ __('Book a donation') }}</a>
                @else
                    <a href="{{ route('register') }}" class="rounded-md bg-white px-5 py-3 font-semibold text-red-700 hover:bg-red-50">{{ __('Register as a donor') }}</a>
                    <a href="{{ route('login') }}" class="rounded-md border border-white/60 px-5 py-3 font-semibold text-white hover:bg-white/10">{{ __('Log in') }}</a>
                @endauth
            </div>
        </div>
    </section>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16 mt-12">

        <!-- Live stock -->
        <section>
            <h2 class="text-2xl font-bold text-gray-900">{{ __('Blood stock right now') }}</h2>
            <p class="mt-1 text-sm text-gray-600">{{ __('Units on the shelf, updated live. Low or critical types need donors most.') }}</p>

            <div class="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-4">
                @foreach ($stock as $type => $info)
                    <div class="rounded-lg border p-4 {{ $levels[$info['level']]['card'] }}">
                        <div class="text-2xl font-bold text-gray-900">{{ $type }}</div>
                        <div class="mt-1 text-3xl font-semibold {{ $levels[$info['level']]['text'] }}">{{ $info['units'] }}</div>
                        <div class="text-xs uppercase tracking-wide {{ $levels[$info['level']]['text'] }}">{{ $levels[$info['level']]['label'] }}</div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Next drive -->
        <section>
            <h2 class="text-2xl font-bold text-gray-900">{{ __('Next blood drive') }}</h2>

            @if ($nextDrive)
                <div class="mt-6 rounded-lg bg-white p-6 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p class="text-lg font-semibold text-gray-900">{{ $nextDrive->title }}</p>
                        <p class="text-gray-700">{{ $nextDrive->drive_date->format('l, F j, Y') }} · {{ $nextDrive->timeRange() }}</p>
                        <p class="text-gray-500">{{ $nextDrive->location }}</p>
                        @if ($nextDrive->description)
                            <p class="mt-2 text-sm text-gray-600">{{ $nextDrive->description }}</p>
                        @endif
                    </div>
                    <div class="sm:text-right">
                        <p class="text-sm {{ $nextDrive->slotsLeft() > 0 ? 'text-green-700' : 'text-red-700' }}">
                            @if ($nextDrive->slotsLeft() > 0)
                                {{ trans_choice(':count slot left|:count slots left', $nextDrive->slotsLeft()) }}
                            @else
                                {{ __('Fully booked') }}
                            @endif
                        </p>
                        <a href="{{ auth()->check() ? route('appointments.index') : route('register') }}" class="mt-2 inline-block rounded-md bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-600">
                            {{ auth()->check() ? __('Book a slot') : __('Register to book') }}
                        </a>
                    </div>
                </div>
            @else
                <p class="mt-6 rounded-lg bg-white p-6 text-gray-500 shadow-sm">{{ __('No blood drives are scheduled right now. Check back soon.') }}</p>
            @endif
        </section>

        <!-- Who can donate -->
        <section>
            <h2 class="text-2xl font-bold text-gray-900">{{ __('Who can donate?') }}</h2>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <p class="text-3xl font-bold text-red-700">{{ \App\Support\Eligibility::MIN_AGE }}–{{ \App\Support\Eligibility::MAX_AGE }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ __('years old') }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <p class="text-3xl font-bold text-red-700">{{ \App\Support\Eligibility::MIN_WEIGHT_KG }} kg</p>
                    <p class="mt-1 text-sm text-gray-600">{{ __('minimum weight') }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <p class="text-3xl font-bold text-red-700">{{ \App\Support\Eligibility::DAYS_BETWEEN_DONATIONS }} days</p>
                    <p class="mt-1 text-sm text-gray-600">{{ __('between donations') }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <p class="text-3xl font-bold text-red-700">{{ __('Healthy') }}</p>
                    <p class="mt-1 text-sm text-gray-600">{{ __('not pregnant, no recent tattoo or piercing, no recent travel to risk areas') }}</p>
                </div>
            </div>
            <p class="mt-4 text-sm text-gray-500">{{ __('Register and the system checks your eligibility for you, including a countdown if you donated recently.') }}</p>
        </section>
    </div>
</x-public-layout>
