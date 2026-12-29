<x-admin-layout title="Second login step" subtitle="The code from your phone that you type after your password.">
    <form method="POST" action="{{ route('admin.two-factor.update') }}" class="adm-card max-w-2xl p-5 md:p-6">
        @csrf @method('PUT')
        <p class="text-sm">Your authenticator app is connected. You have <strong>{{ $codesLeft }}</strong> of {{ \App\Services\TwoFactorService::BACKUP_CODES }} backup codes left.</p>

        <fieldset class="mt-6">
            <legend class="adm-label">What do you want to change?</legend>
            <div class="mt-2 grid gap-2">
                @foreach (['codes' => ['Make new backup codes', 'The old ones stop working.'], 'phone' => ['Connect a new phone', 'The app on your old phone stops working. You scan a new QR code next.']] as $value => [$label, $help])
                    <label class="flex cursor-pointer items-start gap-3 rounded-md border border-ink/15 p-3 hover:bg-sand/40">
                        <input type="radio" name="change" value="{{ $value }}" required @checked(old('change', 'codes') === $value) class="mt-0.5 border-ink/30 text-ink focus:ring-ink">
                        <span><span class="block text-sm font-semibold">{{ $label }}</span><span class="block text-xs text-gray-500">{{ $help }}</span></span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="mt-6">
            <label class="adm-label" for="code">Code from your app, or a backup code</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required class="mt-1 w-full max-w-xs adm-input">
        </div>
        <button type="submit" class="mt-6 adm-btn adm-btn-primary">Continue</button>
    </form>
</x-admin-layout>
