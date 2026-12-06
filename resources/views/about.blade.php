<x-public-layout>
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-12 space-y-8">
        <h1 class="text-3xl font-bold text-gray-900">{{ __('About :name', ['name' => config('app.name')]) }}</h1>

        <p class="text-gray-700">
            {{ __(':name connects volunteer blood donors with the people who need blood. Donors register once, see right away whether they can donate, and book a slot at the next blood drive. Staff keep track of every blood unit, from collection to use or expiry.', ['name' => config('app.name')]) }}
        </p>

        <section>
            <h2 class="text-xl font-semibold text-gray-900">{{ __('What the system does') }}</h2>
            <ul class="mt-3 list-disc pl-5 space-y-1 text-gray-700">
                <li>{{ __('Checks donor eligibility automatically (age, weight, health screening and the waiting time since the last donation).') }}</li>
                <li>{{ __('Lets donors book, cancel and reschedule appointments at blood drives.') }}</li>
                <li>{{ __('Tracks blood stock by type and expiry date, and shows it live on the home page.') }}</li>
                <li>{{ __('Matches urgent blood requests to compatible, eligible donors and notifies them.') }}</li>
            </ul>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-gray-900">{{ __('Your privacy') }}</h2>
            <p class="mt-3 text-gray-700">{{ __('Public pages only show blood stock counts and drive details. Your health and contact details are visible to blood bank staff only, and patient details are never shown to donors.') }}</p>
        </section>

        <a href="{{ route('contact.create') }}" class="inline-block text-red-700 font-medium hover:underline">{{ __('Questions? Contact us') }} &rarr;</a>
    </div>
</x-public-layout>
