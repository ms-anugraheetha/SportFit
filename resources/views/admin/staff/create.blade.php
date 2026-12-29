<x-admin-layout title="Add staff">
    <x-slot name="actions"><a href="{{ route('admin.staff.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All staff</a></x-slot>
    <form method="POST" action="{{ route('admin.staff.store') }}" class="adm-card p-5 md:p-6" x-data="{ signIn: '{{ old('sign_in', $canEmail ? 'link' : 'temporary') === 'link' ? 'link' : 'temporary' }}' }">
        @csrf
        @include('admin.staff._details')

        <div class="mt-6">
            @if ($canEmail)
                <fieldset>
                    <legend class="adm-label">How they get their password</legend>
                    <label class="mt-1 flex min-h-[2.75rem] cursor-pointer items-center gap-3 text-sm md:min-h-[2.25rem]">
                        <input type="radio" name="sign_in" value="link" x-model="signIn" class="border-ink/30 text-ink focus:ring-ink"> Email them a link to choose one (works for 3 days)
                    </label>
                    <label class="flex min-h-[2.75rem] cursor-pointer items-center gap-3 text-sm md:min-h-[2.25rem]">
                        <input type="radio" name="sign_in" value="temporary" x-model="signIn" class="border-ink/30 text-ink focus:ring-ink"> I will give them a temporary one
                    </label>
                </fieldset>
                <div class="mt-3" x-show="signIn === 'temporary'" x-cloak>
                    @include('admin.staff._temporary-password', ['required' => new \Illuminate\Support\HtmlString('x-bind:required="signIn === \'temporary\'"')])
                </div>
            @else
                <input type="hidden" name="sign_in" value="temporary">
                @include('admin.staff._temporary-password')
                <p class="adm-help">Once the site can send email, you can email new staff a link instead.</p>
            @endif
        </div>

        <div class="mt-6 flex gap-3">
            <button type="submit" class="adm-btn adm-btn-primary">Add staff</button>
            <a href="{{ route('admin.staff.index') }}" class="adm-btn text-gray-600 hover:text-ink">Cancel</a>
        </div>
    </form>
</x-admin-layout>
