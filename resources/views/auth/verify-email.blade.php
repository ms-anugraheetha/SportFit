<x-auth-layout :title="__('Verify your email')">
    <x-auth-heading>{{ __('Verify your email') }}</x-auth-heading>
    <p class="mt-3 leading-relaxed text-gray-600">{{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}</p>

    @if (session('status') == 'verification-link-sent')
        <div class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm font-medium text-green-800" role="status">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="mt-8">
        @csrf
        <button type="submit" class="btn-brand btn-auth">{{ __('Resend Verification Email') }}</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="touch-target px-4 text-sm font-semibold text-gray-700 hover:text-ink">{{ __('Log Out') }}</button>
    </form>
</x-auth-layout>
