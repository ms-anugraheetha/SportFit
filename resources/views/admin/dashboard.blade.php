<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Admin</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900">
                <p>Signed in as {{ Auth::user()->name }} ({{ Auth::user()->role->label() }}).</p>
                <p class="mt-2 text-gray-500">The admin screens are built in the next step.</p>
            </div>
        </div>
    </div>
</x-app-layout>
