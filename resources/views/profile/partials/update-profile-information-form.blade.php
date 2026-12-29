<div>
    <header>
        <h2 id="details-title" class="text-lg font-bold">{{ __('Personal details') }}</h2>
        <p class="mt-1 text-sm text-gray-600">{{ __("Update your name and the email address we use for your orders.") }}</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-4" x-data="{ email: $el.dataset.email, saved: $el.dataset.saved }" data-email="{{ old('email', $user->email) }}" data-saved="{{ $user->email }}">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="first_name" :value="__('First name')" />
                <x-text-input id="first_name" name="first_name" type="text" class="mt-1" :value="old('first_name', $user->first_name)" required autocomplete="given-name" />
                <x-input-error class="mt-2" :messages="$errors->get('first_name')" />
            </div>
            <div>
                <x-input-label for="last_name" :value="__('Last name')" />
                <x-text-input id="last_name" name="last_name" type="text" class="mt-1" :value="old('last_name', $user->last_name)" required autocomplete="family-name" />
                <x-input-error class="mt-2" :messages="$errors->get('last_name')" />
            </div>
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" dir="ltr" class="mt-1 text-start" :value="old('email', $user->email)" x-model="email" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 rounded-md border border-brand/30 bg-sand/60 p-3 text-sm">
                    <p>{{ __('Your email address is unverified.') }}
                        <button form="send-verification" class="font-semibold underline hover:text-brand-dark">{{ __('Click here to re-send the verification email.') }}</button>
                    </p>
                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-semibold">{{ __('A new verification link has been sent to your email address.') }}</p>
                    @endif
                </div>
            @endif
        </div>

        {{-- Only needed when the email changes. --}}
        <div x-show="email.trim() !== saved" @unless ($errors->has('current_password')) x-cloak @endunless>
            <x-input-label for="profile_current_password" :value="__('Current Password')" />
            <x-text-input id="profile_current_password" name="current_password" type="password" class="mt-1" autocomplete="current-password" x-bind:required="email.trim() !== saved" aria-describedby="profile_current_password_hint" />
            <p id="profile_current_password_hint" class="mt-2 text-sm text-gray-600">{{ __('Enter your current password to change your email address.') }}</p>
            <x-input-error class="mt-2" :messages="$errors->get('current_password')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>
            @if (session('status') === 'profile-updated')
                <p x-data="briefly" x-show="show" x-transition role="status" class="inline-flex items-center gap-1 text-sm font-semibold text-ink"><x-icon name="check" class="w-4 h-4" /> {{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</div>
