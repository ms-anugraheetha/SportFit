<x-store-layout :title="__('My addresses')" :flash="true">
    <div class="max-w-6xl mx-auto px-4 py-5 md:py-8">
        <h1 class="heading-display text-2xl md:text-3xl">{{ __('My addresses') }}</h1>
        <x-verify-email-reminder class="mt-5" />
        <div class="mt-5 md:mt-8 grid grid-cols-1 md:grid-cols-[13rem_minmax(0,1fr)] gap-5 md:gap-8 items-start">
            <div class="md:sticky md:top-24"><x-account-nav current="addresses" /></div>
            <div class="min-w-0">
                @if ($addresses->isEmpty())
                    <div class="rounded-lg border border-ink/10 bg-white p-6 text-gray-600">
                        <p>{{ __('You have no saved addresses yet.') }}</p>
                        <p class="text-sm mt-1">{{ __('Save your addresses to check out faster.') }}</p>
                        <a href="{{ route('addresses.create') }}" class="btn-brand mt-4">{{ __('Add address') }}</a>
                    </div>
                @else
                    <ul class="grid grid-cols-1 lg:grid-cols-2 gap-3 md:gap-4">
                        @foreach ($addresses as $address)
                            <li class="flex flex-col justify-between gap-3 rounded-lg border border-ink/10 bg-white p-4 md:p-5">
                                <x-saved-address :address="$address" />
                                <div class="flex flex-wrap items-center gap-x-5 border-t border-ink/10 pt-2 text-sm font-semibold">
                                    <a href="{{ route('addresses.edit', ['address' => $address->id]) }}" class="inline-flex items-center min-h-[2.75rem] hover:underline">{{ __('Edit') }}</a>
                                    @unless ($address->is_default)
                                        <form method="POST" action="{{ route('addresses.default', ['address' => $address->id]) }}">
                                            @csrf
                                            @method('patch')
                                            <button class="inline-flex items-center min-h-[2.75rem] hover:underline">{{ __('Set as default') }}</button>
                                        </form>
                                    @endunless
                                    <button type="button" x-data @click="$dispatch('open-modal', 'delete-address-{{ $address->id }}')" class="inline-flex items-center min-h-[2.75rem] text-brand-dark hover:underline">{{ __('Delete') }}</button>
                                </div>
                                <x-modal name="delete-address-{{ $address->id }}" max-width="md" focusable>
                                    <form method="POST" action="{{ route('addresses.destroy', ['address' => $address->id]) }}" class="p-5 md:p-6 pb-safe">
                                        @csrf
                                        @method('delete')
                                        <h2 class="text-lg font-bold">{{ __('Are you sure you want to delete this address?') }}</h2>
                                        <p class="mt-2 text-sm text-gray-600">{{ $address->streetLine() }}</p>
                                        <p class="mt-2 text-sm text-gray-600">{{ __('Past orders are not affected.') }}</p>
                                        <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                                            <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                                            <x-danger-button>{{ __('Delete address') }}</x-danger-button>
                                        </div>
                                    </form>
                                </x-modal>
                            </li>
                        @endforeach
                    </ul>
                    @if ($addresses->count() < $limit)
                        <a href="{{ route('addresses.create') }}" class="btn-brand mt-4">{{ __('Add address') }}</a>
                    @else
                        <p class="mt-4 text-sm text-gray-600">{{ __('You can save up to :count addresses. Delete one to add another.', ['count' => $limit]) }}</p>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-store-layout>
