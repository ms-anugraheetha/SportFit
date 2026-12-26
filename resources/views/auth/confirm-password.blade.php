<x-auth-layout :title="__('Confirm Password')">
    <x-auth-heading>{{ __('Confirm Password') }}</x-auth-heading>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf

        <x-password-field name="password" :label="__('Password')" />
        <button type="submit" class="btn-brand btn-auth">{{ __('Confirm') }}</button>
    </form>
</x-auth-layout>
