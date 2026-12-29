<x-auth-layout title="Save your backup codes">
    <x-auth-heading>Save your backup codes</x-auth-heading>
    <p class="mt-3 text-sm text-gray-600">If you lose your phone, type one of these instead of the code from the app. Each works once. <strong class="text-ink">They are shown only now</strong>, so write them down or keep them in a password manager, not on the same phone.</p>

    <ul class="mt-6 grid grid-cols-2 gap-x-4 gap-y-3 rounded-lg bg-sand p-5 text-center font-mono text-lg font-semibold" dir="ltr">
        @foreach ($codes as $code)
            <li>{{ $code }}</li>
        @endforeach
    </ul>

    <a href="{{ route('admin.dashboard') }}" class="btn-brand btn-auth mt-8">I have saved them</a>
</x-auth-layout>
