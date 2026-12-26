<x-auth-layout :title="__('Create an account')">
    <x-auth-heading>{{ __('Create an account') }}</x-auth-heading>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <x-auth-field name="first_name" :label="__('First name')" type="text" :value="old('first_name')" autofocus autocomplete="given-name" />
            <x-auth-field name="last_name" :label="__('Last name')" type="text" :value="old('last_name')" autocomplete="family-name" />
        </div>
        <x-auth-field name="email" :label="__('Email')" type="email" :value="old('email')" autocomplete="username" dir="ltr" />
        <x-password-field name="password" :label="__('Password')" autocomplete="new-password" :hint="\App\Support\PasswordRules::hint()" />
        <x-password-field name="password_confirmation" :label="__('Confirm Password')" autocomplete="new-password" />
        <button type="submit" class="btn-brand btn-auth">{{ __('Register') }}</button>
    </form>

    <p class="mt-8 border-t border-ink/10 pt-6 text-center text-sm text-gray-600">
        {{ __('Already registered?') }}
        <a href="{{ route('login') }}" class="ms-1 inline-flex min-h-[2.75rem] items-center font-bold text-brand-dark hover:text-brand">{{ __('Log in') }}</a>
    </p>
</x-auth-layout>
