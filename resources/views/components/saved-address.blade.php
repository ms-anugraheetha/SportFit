@props(['address'])
{{-- One saved address: label, name, phone, street and area, with a note when we no longer deliver there. --}}
<div {{ $attributes->merge(['class' => 'text-sm leading-relaxed min-w-0 break-words']) }}>
    @if ($address->address_type || $address->is_default)
        <p class="flex flex-wrap items-center gap-2 mb-1">
            @if ($address->address_type)<span class="font-bold text-base">{{ $address->address_type }}</span>@endif
            @if ($address->is_default)<span class="rounded-full bg-ink text-white text-xs font-semibold px-2 py-0.5">{{ __('Default') }}</span>@endif
        </p>
    @endif
    <p class="font-semibold">{{ $address->full_name }}</p>
    <p class="text-gray-600"><span dir="ltr">+965 {{ $address->phone }}</span></p>
    <p class="text-gray-600">{{ $address->streetLine() }}</p>
    <p class="text-gray-600">{{ $address->areaLine() }}</p>
    @unless ($address->isDeliverable())
        <p class="mt-1 font-medium text-red-700">{{ __('We do not deliver to this area at the moment. Please choose another area.') }}</p>
    @endunless
</div>
