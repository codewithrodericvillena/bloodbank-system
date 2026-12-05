@props(['drive' => null, 'action', 'method' => 'POST', 'submit'])

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label for="title" :value="__('Title')" />
        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title', $drive?->title)" required autofocus />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <x-input-label for="drive_date" :value="__('Date')" />
            <x-text-input id="drive_date" name="drive_date" type="date" min="{{ today()->format('Y-m-d') }}" class="mt-1 block w-full" :value="old('drive_date', $drive?->drive_date?->format('Y-m-d'))" required />
            <x-input-error :messages="$errors->get('drive_date')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="start_time" :value="__('Start time')" />
            <x-text-input id="start_time" name="start_time" type="time" class="mt-1 block w-full" :value="old('start_time', $drive ? substr($drive->start_time, 0, 5) : '08:00')" required />
            <x-input-error :messages="$errors->get('start_time')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="end_time" :value="__('End time')" />
            <x-text-input id="end_time" name="end_time" type="time" class="mt-1 block w-full" :value="old('end_time', $drive ? substr($drive->end_time, 0, 5) : '12:00')" required />
            <x-input-error :messages="$errors->get('end_time')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="location" :value="__('Location')" />
        <x-text-input id="location" name="location" type="text" class="mt-1 block w-full" :value="old('location', $drive?->location)" required />
        <x-input-error :messages="$errors->get('location')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="slots_available" :value="__('Donor slots')" />
        <x-text-input id="slots_available" name="slots_available" type="number" min="1" max="1000" class="mt-1 block w-full" :value="old('slots_available', $drive?->slots_available ?? 50)" required />
        <x-input-error :messages="$errors->get('slots_available')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="description" :value="__('Description (optional)')" />
        <textarea id="description" name="description" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('description', $drive?->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>{{ $submit }}</x-primary-button>
        <a href="{{ route('admin.drives.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">{{ __('Cancel') }}</a>
    </div>
</form>
