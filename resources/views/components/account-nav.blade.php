@props(['current' => 'overview'])
@php
    $items = [
        ['overview', __('Overview'), route('profile.edit'), 'user'],
        ['orders', __('My orders'), route('orders.index'), 'box'],
        ['addresses', __('My addresses'), route('addresses.index'), 'pin'],
        ['wishlist', __('My wishlist'), route('wishlist.index'), 'heart'],
    ];
@endphp
<nav aria-label="{{ __('Account') }}" class="-mx-4 px-4 md:mx-0 md:px-0 overflow-x-auto scrollbar-none">
    <ul class="flex md:flex-col gap-2 md:gap-1 w-max md:w-auto">
        @foreach ($items as [$key, $label, $url, $icon])
            <li>
                <a href="{{ $url }}" @if ($current === $key) aria-current="page" @endif
                   class="inline-flex md:flex items-center gap-2 min-h-[2.75rem] px-4 rounded-md text-sm font-semibold whitespace-nowrap transition {{ $current === $key ? 'bg-ink text-white' : 'bg-white border border-ink/10 md:border-transparent hover:bg-sand' }}">
                    <x-icon :name="$icon" class="w-4 h-4" /> {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
