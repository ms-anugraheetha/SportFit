<x-auth-layout title="Protect your account">
    <x-auth-heading>Protect your account</x-auth-heading>
    <p class="mt-3 text-sm text-gray-600">Staff log in with a password and a code from their phone, so a stolen password alone can't open the admin panel. You set this up once.</p>

    <ol class="mt-7 space-y-6 text-sm">
        <li>
            <p class="font-bold">1. Get an authenticator app on your phone</p>
            <p class="mt-1 text-gray-600">Google Authenticator or Microsoft Authenticator, both free. Skip this if you already have one.</p>
        </li>
        <li>
            <p class="font-bold">2. Scan this with the app</p>
            <div class="mt-3 w-fit rounded-lg border border-ink/10 bg-white p-2" role="img" aria-label="QR code for your authenticator app">{!! $qrCode !!}</div>
            <p class="mt-3"><a href="{{ $link }}" class="inline-flex min-h-[2.75rem] items-center font-semibold text-brand-dark underline lg:hidden">On your phone now? Open it in the app</a></p>
            <p class="text-gray-600">Can't scan? Type this key into the app:</p>
            <p class="mt-1 select-all break-words font-mono font-semibold" dir="ltr">{{ $secret }}</p>
        </li>
        <li>
            <p class="font-bold">3. Type the 6 digits the app shows</p>
            <form method="POST" action="{{ route('admin.two-factor.enable') }}" class="mt-3 space-y-5">
                @csrf
                @include('admin.two-factor._code', ['autofocus' => false])
                <button type="submit" class="btn-brand btn-auth">Continue</button>
            </form>
        </li>
    </ol>
    @include('admin.two-factor._logout')
</x-auth-layout>
