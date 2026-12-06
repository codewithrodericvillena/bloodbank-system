<x-public-layout>
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <h1 class="text-3xl font-bold text-gray-900">{{ __('How to donate blood') }}</h1>

        <ol class="space-y-4">
            @foreach ([
                __('Register') => __('Create a free donor account and fill in your donor details.'),
                __('Check eligibility') => __('Your dashboard tells you whether you can donate today, or how many days to wait.'),
                __('Book a slot') => __('Pick an upcoming blood drive and a time that suits you.'),
                __('Donate') => __('Bring a valid ID, eat well and drink water beforehand. The donation itself takes about 10 minutes.'),
            ] as $title => $text)
                <li class="flex gap-4 rounded-lg bg-white p-4 shadow-sm">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-700 font-bold text-white">{{ $loop->iteration }}</span>
                    <div>
                        <p class="font-semibold text-gray-900">{{ $title }}</p>
                        <p class="text-gray-600">{{ $text }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        <section class="rounded-lg bg-white p-5 shadow-sm">
            <h2 class="text-lg font-semibold text-gray-900">{{ __('Requirements') }}</h2>
            <p class="mt-2 text-gray-700">
                {{ __('Age :min–:max, at least :kg kg, and :days days since your last donation. Some health conditions, recent tattoos or piercings, and recent travel can delay your donation.', [
                    'min' => \App\Support\Eligibility::MIN_AGE,
                    'max' => \App\Support\Eligibility::MAX_AGE,
                    'kg' => \App\Support\Eligibility::MIN_WEIGHT_KG,
                    'days' => \App\Support\Eligibility::DAYS_BETWEEN_DONATIONS,
                ]) }}
            </p>
        </section>

        @auth
            <a href="{{ route('appointments.index') }}" class="inline-block rounded-md bg-red-700 px-5 py-3 font-semibold text-white hover:bg-red-600">{{ __('Book a donation') }}</a>
        @else
            <a href="{{ route('register') }}" class="inline-block rounded-md bg-red-700 px-5 py-3 font-semibold text-white hover:bg-red-600">{{ __('Register as a donor') }}</a>
        @endauth
    </div>
</x-public-layout>
