<x-auth-layout :title="__('Reset Password')">
    <x-auth-heading>{{ __('Reset Password') }}</x-auth-heading>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-auth-field name="email" :label="__('Email')" type="email" :value="old('email', $request->email)" autofocus autocomplete="username" dir="ltr" />
        <x-password-field name="password" :label="__('Password')" autocomplete="new-password" :hint="\App\Support\PasswordRules::hint()" />
        <x-password-field name="password_confirmation" :label="__('Confirm Password')" autocomplete="new-password" />
        <button type="submit" class="btn-brand btn-auth">{{ __('Reset Password') }}</button>
    </form>
</x-auth-layout>
