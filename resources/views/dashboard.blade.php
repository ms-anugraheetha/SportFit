<x-store-layout :title="__('Dashboard')" :flash="true">
    <div class="max-w-6xl mx-auto px-4 py-5 md:py-8">
        <h1 class="heading-display text-2xl md:text-3xl">{{ __('Welcome back, :name', ['name' => Auth::user()->first_name ?: Auth::user()->name]) }}</h1>
        <p class="mt-1 text-gray-600">{{ __('Your account at a glance.') }}</p>
        <x-verify-email-reminder class="mt-5" />
        <div class="mt-6 grid grid-cols-1 md:grid-cols-[13rem_minmax(0,1fr)] gap-5 md:gap-8 items-start">
            <x-account-nav current="" />
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach ([[__('My orders'), route('orders.index'), 'box'], [__('My wishlist'), route('wishlist.index'), 'heart'], [__('Profile'), route('profile.edit'), 'user']] as [$label, $url, $icon])
                    <a href="{{ $url }}" class="flex items-center gap-3 rounded-lg border border-ink/10 bg-white p-4 min-h-[4rem] hover:bg-sand/60 font-semibold">
                        <x-icon :name="$icon" class="w-5 h-5 text-brand" /> {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-store-layout>
