@php
    $prefill = $address->formValues();
    $config = \App\Support\DeliveryAddress::formConfig(old('area_id', $prefill['area_id']), $errors->getMessages());
    $input = 'mt-1 w-full min-h-[2.75rem] border-gray-300 rounded focus:border-ink focus:ring-ink';
    $title = $address->exists ? __('Edit address') : __('Add address');
@endphp
<x-store-layout :title="$title">
    <div class="max-w-6xl mx-auto px-4 py-5 md:py-8">
        <h1 class="heading-display text-2xl md:text-3xl">{{ $title }}</h1>
        <div class="mt-5 md:mt-8 grid grid-cols-1 md:grid-cols-[13rem_minmax(0,1fr)] gap-5 md:gap-8 items-start">
            <div class="md:sticky md:top-24"><x-account-nav current="addresses" /></div>
            <form method="POST" action="{{ $address->exists ? route('addresses.update', ['address' => $address->id]) : route('addresses.store') }}" novalidate
                  class="min-w-0 rounded-lg border border-ink/10 bg-white p-4 md:p-6"
                  x-data="checkout($el.dataset.config)" data-config="{{ \Illuminate\Support\Js::encode($config) }}"
                  @submit="submit($event)" @input="recheck($event)" @focusout="blurred($event)">
                @csrf
                @if ($address->exists) @method('put') @endif

                @if ($address->exists && ! $address->isDeliverable())
                    <p class="mb-4 text-sm font-medium text-red-700">{{ $address->areaLine() }}: {{ __('We do not deliver to this area at the moment. Please choose another area.') }}</p>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium" for="label">{{ __('Address label (optional)') }}</label>
                        <input id="label" name="label" maxlength="30" value="{{ old('label', $address->address_type) }}" placeholder="{{ __('Home, Work, Gym...') }}" class="{{ $input }}">
                        <x-input-error :messages="$errors->get('label')" class="mt-2" />
                    </div>
                    @include('addresses._contact_fields')
                    @include('addresses._address_fields')
                    @unless ($address->is_default)
                        <label class="sm:col-span-2 inline-flex items-center gap-3 min-h-[2.75rem] cursor-pointer">
                            <input type="checkbox" name="is_default" value="1" @checked(old('is_default')) class="w-5 h-5 rounded border-gray-300 text-ink focus:ring-ink">
                            <span class="text-sm font-medium">{{ __('Use as my default address') }}</span>
                        </label>
                    @endunless
                </div>

                <div class="mt-6 flex flex-col-reverse sm:flex-row gap-3">
                    <a href="{{ route('addresses.index') }}" class="btn-outline">{{ __('Cancel') }}</a>
                    <button type="submit" class="btn-brand disabled:opacity-50" :disabled="submitting">{{ __('Save address') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-store-layout>
