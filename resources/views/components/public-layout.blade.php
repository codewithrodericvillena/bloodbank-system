<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900">
        <header class="bg-white border-b border-gray-100">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold text-red-700">
                    <span aria-hidden="true">🩸</span> {{ config('app.name') }}
                </a>

                <nav class="flex items-center gap-4 text-sm">
                    <a href="{{ route('assistant.show') }}" class="text-gray-600 hover:text-gray-900">{{ __('Ask us') }}</a>
                    <a href="{{ route('donate') }}" class="text-gray-600 hover:text-gray-900">{{ __('Donate') }}</a>
                    <a href="{{ route('about') }}" class="text-gray-600 hover:text-gray-900">{{ __('About') }}</a>
                    <a href="{{ route('contact.create') }}" class="text-gray-600 hover:text-gray-900">{{ __('Contact') }}</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-md bg-red-700 px-3 py-2 font-medium text-white hover:bg-red-600">{{ __('Go to dashboard') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="text-gray-600 hover:text-gray-900">{{ __('Log in') }}</a>
                        <a href="{{ route('register') }}" class="rounded-md bg-red-700 px-3 py-2 font-medium text-white hover:bg-red-600">{{ __('Register as a donor') }}</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main>
            {{ $slot }}
        </main>

        <footer class="mt-16 border-t border-gray-100 bg-white">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-sm text-gray-500">
                &copy; {{ date('Y') }} {{ config('app.name') }}. {{ __('Every donation counts.') }}
            </div>
        </footer>
    </body>
</html>
