<x-auth-layout :title="__('Log in')">
    <x-auth-heading>{{ __('Welcome back') }}</x-auth-heading>

    <!-- Session Status -->
    <x-auth-session-status class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-green-800" role="status" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <x-auth-field name="email" :label="__('Email')" type="email" :value="old('email')" autofocus autocomplete="username" dir="ltr" />
        <x-password-field name="password" :label="__('Password')" />

        <!-- Remember Me -->
        <div class="flex flex-wrap items-center justify-between gap-x-2">
            <label for="remember_me" class="inline-flex min-h-[2.75rem] cursor-pointer items-center">
                <input id="remember_me" type="checkbox" class="rounded border-ink/30 text-brand focus:ring-brand" name="remember">
                <span class="ms-2.5 text-sm text-gray-700">{{ __('Remember me') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="inline-flex min-h-[2.75rem] items-center text-sm font-semibold text-ink hover:text-brand-dark" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif
        </div>

        <button type="submit" class="btn-brand btn-auth">{{ __('Log in') }}</button>
    </form>

    @if ($guestUrl)
        <a href="{{ $guestUrl }}" class="btn-outline btn-auth mt-3">{{ __('Continue as guest') }}</a>
    @endif

    <p class="mt-8 border-t border-ink/10 pt-6 text-center text-sm text-gray-600">
        {{ __('New to SportFit?') }}
        <a href="{{ route('register') }}" class="ms-1 inline-flex min-h-[2.75rem] items-center font-bold text-brand-dark hover:text-brand">{{ __('Create an account') }}</a>
    </p>
</x-auth-layout>
