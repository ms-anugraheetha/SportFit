<x-auth-layout title="Enter your code">
    <x-auth-heading>Enter your code</x-auth-heading>
    <p class="mt-3 text-sm text-gray-600">Open the authenticator app on your phone and type the 6 digits it shows for {{ config('app.name') }}.</p>

    <form method="POST" action="{{ route('admin.two-factor.verify') }}" class="mt-8 space-y-5">
        @csrf
        @include('admin.two-factor._code')
        <button type="submit" class="btn-brand btn-auth">Continue</button>
    </form>

    <p class="mt-8 border-t border-ink/10 pt-6 text-sm text-gray-600"><strong class="text-ink">Don't have your phone?</strong> Type one of your backup codes instead. If you don't have those either, ask an Owner to reset your second login step.</p>
    @include('admin.two-factor._logout')
</x-auth-layout>
