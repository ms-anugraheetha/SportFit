<x-admin-layout title="Staff" subtitle="People who can use this admin panel.">
    <x-slot name="actions"><a href="{{ route('admin.staff.create') }}" class="adm-btn adm-btn-primary">Add staff</a></x-slot>

    <div class="adm-card overflow-x-auto">
        <table class="adm-table table-stack">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($staff as $person)
                    <tr>
                        <td data-label="Name" class="font-medium">{{ $person->name }}</td>
                        <td data-label="Email">{{ $person->email }}</td>
                        <td data-label="Role">{{ $person->role->label() }}</td>
                        <td data-label="Status">
                            @if (! $person->isActive())
                                <span class="adm-badge adm-badge-muted">Access off</span>
                            @elseif ($person->password === null)
                                <span class="adm-badge adm-badge-warn">Password not chosen yet</span>
                            @elseif ($person->must_change_password)
                                <span class="adm-badge adm-badge-warn">Temporary password</span>
                            @else
                                <span class="adm-badge adm-badge-ok">Active</span>
                            @endif
                            @if ($person->isActive() && ! $person->hasTwoFactor())
                                <span class="adm-badge adm-badge-warn">Phone code not set up yet</span>
                            @endif
                        </td>
                        <td data-label="" class="text-end">
                            @if ($person->is(auth()->user()))
                                <a href="{{ route('profile.edit') }}" class="adm-link">Your profile</a>
                            @else
                                <x-admin.row-actions label="Actions for {{ $person->name }}">
                                    <a href="{{ route('admin.staff.edit', $person) }}" class="adm-menu-item" role="menuitem">Edit</a>
                                    <form method="POST" action="{{ route('admin.staff.access', $person) }}" @if ($person->isActive()) onsubmit="return confirm('Switch off access? They are logged out and cannot log in.')" @endif>
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="active" value="{{ $person->isActive() ? 0 : 1 }}">
                                        <button type="submit" class="adm-menu-item {{ $person->isActive() ? 'text-brand-dark' : '' }}" role="menuitem">{{ $person->isActive() ? 'Switch off access' : 'Switch on access' }}</button>
                                    </form>
                                </x-admin.row-actions>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin-layout>
