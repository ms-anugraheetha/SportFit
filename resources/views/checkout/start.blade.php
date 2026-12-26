{{-- Guests choose how to check out. Logged-in customers never see this page. --}}
<x-store-layout :title="__('Checkout')">
    <div class="mx-auto max-w-md px-4 py-10 md:py-16">
        <h1 class="text-center [text-wrap:balance] text-2xl font-extrabold tracking-tight md:text-3xl">{{ __('How would you like to check out?') }}</h1>

        <div class="mt-8 space-y-3">
            <a href="{{ route('checkout.create') }}" class="btn-brand btn-auth">{{ __('Continue as guest') }}</a>
            <a href="{{ route('checkout.start', ['then' => 'login']) }}" class="btn-outline btn-auth">{{ __('Log in') }}</a>
            <a href="{{ route('checkout.start', ['then' => 'register']) }}" class="btn-outline btn-auth">{{ __('Create an account') }}</a>
        </div>

        <p class="mt-6 text-center">
            <a href="{{ route('cart.index') }}" class="inline-flex min-h-[2.75rem] items-center text-sm font-semibold text-gray-700 hover:text-ink">{{ __('Back to cart') }}</a>
        </p>
    </div>
</x-store-layout>
