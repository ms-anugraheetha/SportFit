<x-auth-layout :title="__('Forgot your password?')">
    <x-auth-heading>{{ __('Forgot your password?') }}</x-auth-heading>

    <x-auth-session-status class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-green-800" role="status" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf

        <x-auth-field name="email" :label="__('Email')" type="email" :value="old('email')" autofocus autocomplete="email" dir="ltr" />
        <button type="submit" class="btn-brand btn-auth">{{ __('Email Password Reset Link') }}</button>
    </form>

    <p class="mt-8 border-t border-ink/10 pt-6 text-center text-sm text-gray-600">
        <a href="{{ route('register') }}" class="inline-flex min-h-[2.75rem] items-center font-bold text-brand-dark hover:text-brand">{{ __('Create an account') }}</a>
        <span class="mx-2 text-ink/20" aria-hidden="true">|</span>
        <a href="{{ route('login') }}" class="inline-flex min-h-[2.75rem] items-center font-bold text-ink hover:text-brand-dark">{{ __('Log in') }}</a>
    </p>
</x-auth-layout>
