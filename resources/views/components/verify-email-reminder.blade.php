{{-- Reminder on the account pages until the customer verifies their email. Nothing is blocked. --}}
@if (auth()->user() && ! auth()->user()->hasVerifiedEmail())
    <div {{ $attributes->class('rounded-lg border border-brand/30 bg-sand/60 p-4 text-sm') }} role="status">
        <p class="font-bold">{{ __('Please verify your email address') }}</p>
        @if (session('status') === 'verification-link-sent')
            <p class="mt-1">{{ __('A new verification link has been sent to your email address.') }}</p>
        @else
            <p class="mt-1 text-gray-700">{{ __('Open the link we sent to:') }} <span dir="ltr" class="inline-block max-w-full font-semibold break-all">{{ auth()->user()->email }}</span></p>
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="inline-flex min-h-[2.75rem] items-center font-semibold text-brand-dark underline hover:text-brand">{{ __('Resend Verification Email') }}</button>
            </form>
        @endif
    </div>
@endif
