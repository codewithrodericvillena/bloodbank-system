<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Edit Blood Drive') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @include('admin.drives._form', [
                    'drive' => $drive,
                    'action' => route('admin.drives.update', $drive),
                    'method' => 'PUT',
                    'submit' => __('Save changes'),
                ])
            </div>
        </div>
    </div>
</x-app-layout>
