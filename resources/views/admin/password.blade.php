<x-auth-layout title="Choose your password">
    <x-auth-heading>Choose your password</x-auth-heading>
    <p class="mt-3 text-sm text-gray-600">You logged in with a temporary password. Choose your own to continue.</p>

    <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">
        @csrf
        @method('PUT')

        <x-password-field name="current_password" label="Temporary password" error-bag="updatePassword" />
        <x-password-field name="password" label="New password" autocomplete="new-password" :hint="\App\Support\PasswordRules::hint(auth()->user())" error-bag="updatePassword" />
        <x-password-field name="password_confirmation" label="Confirm new password" autocomplete="new-password" error-bag="updatePassword" />
        <button type="submit" class="btn-brand btn-auth">Save and continue</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="touch-target px-3 text-sm font-medium text-gray-600 underline hover:text-ink">Log out</button>
    </form>
</x-auth-layout>
