<x-admin-layout :title="'Edit '.$staff->name">
    <x-slot name="actions"><a href="{{ route('admin.staff.index') }}" class="adm-btn adm-btn-secondary"><x-icon name="arrow" class="w-3.5 h-3.5 rotate-180" /> All staff</a></x-slot>
    <form method="POST" action="{{ route('admin.staff.update', $staff) }}" class="adm-card p-5 md:p-6">
        @csrf @method('PUT')
        @include('admin.staff._details')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="adm-btn adm-btn-primary">Save</button>
            <a href="{{ route('admin.staff.index') }}" class="adm-btn text-gray-600 hover:text-ink">Cancel</a>
        </div>
    </form>

    @if ($staff->isActive())
        <section class="adm-card mt-5 p-5 md:p-6" aria-labelledby="password-title">
            <h2 id="password-title" class="font-bold">Password</h2>
            <p class="mt-1 text-sm text-gray-600">For someone who forgot theirs or can't log in.</p>
            @if ($canEmail)
                <form method="POST" action="{{ route('admin.staff.link', $staff) }}" class="mt-4 border-b border-ink/10 pb-5">
                    @csrf
                    <button type="submit" class="adm-btn adm-btn-secondary">Email them a link to choose a password</button>
                </form>
            @endif
            <form method="POST" action="{{ route('admin.staff.password', $staff) }}" class="mt-4">
                @csrf @method('PUT')
                @include('admin.staff._temporary-password')
                <button type="submit" class="mt-4 adm-btn adm-btn-secondary">Set temporary password</button>
            </form>
        </section>

        @if ($staff->hasTwoFactor())
            <section class="adm-card mt-5 p-5 md:p-6" aria-labelledby="two-factor-title">
                <h2 id="two-factor-title" class="font-bold">Second login step</h2>
                <p class="mt-1 text-sm text-gray-600">For someone who lost their phone and their backup codes. Make sure it is really them asking: until they connect a new phone, their password alone is enough to do it.</p>
                <form method="POST" action="{{ route('admin.staff.two-factor', $staff) }}" class="mt-4">
                    @csrf @method('DELETE')
                    <button type="submit" class="adm-btn adm-btn-danger">Reset second login step</button>
                </form>
            </section>
        @endif
    @endif
</x-admin-layout>
