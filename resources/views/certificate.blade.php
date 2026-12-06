<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Donation Certificate') }} - {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-100 print:bg-white font-sans antialiased">
        <main class="max-w-3xl mx-auto my-8 print:my-0 px-4">
            <div class="print:hidden mb-4 flex items-center justify-between">
                <a href="{{ route('history') }}" class="text-sm text-gray-600 hover:underline">&larr; {{ __('Back to history') }}</a>
                <button type="button" data-print class="rounded-md bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-600">{{ __('Print / Save as PDF') }}</button>
            </div>

            <section class="bg-white border-8 border-double border-red-700 p-10 text-center">
                <p class="text-sm uppercase tracking-widest text-red-700">{{ config('app.name') }}</p>
                <h1 class="mt-4 text-4xl font-bold text-gray-900">{{ __('Certificate of Appreciation') }}</h1>
                <p class="mt-8 text-gray-600">{{ __('This certifies that') }}</p>
                <p class="mt-2 text-3xl font-semibold text-red-700">{{ $donor->name }}</p>
                <p class="mt-6 text-gray-700">
                    {{ __('generously donated :ml ml of blood on :date', ['ml' => number_format($donation->volume_ml), 'date' => $donation->donation_date->format('F j, Y')]) }}
                    @if ($donation->appointment)
                        {{ __('at :place', ['place' => $donation->appointment->drive->title.', '.$donation->appointment->drive->location]) }}
                    @endif.
                </p>
                <p class="mt-6 text-gray-700">{{ __('Your gift can save up to three lives. Thank you.') }}</p>

                <p class="mt-10 text-xs text-gray-400">{{ __('Certificate no.') }} {{ sprintf('CERT-%06d', $donation->id) }}</p>
            </section>
        </main>
    </body>
</html>
