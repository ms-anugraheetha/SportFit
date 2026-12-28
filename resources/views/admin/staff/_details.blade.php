<div class="grid md:grid-cols-2 gap-4">
    <div>
        <label class="adm-label" for="first_name">First name</label>
        <input id="first_name" name="first_name" type="text" maxlength="100" value="{{ old('first_name', $staff->first_name) }}" required autocomplete="off" class="mt-1 w-full adm-input">
    </div>
    <div>
        <label class="adm-label" for="last_name">Last name</label>
        <input id="last_name" name="last_name" type="text" maxlength="100" value="{{ old('last_name', $staff->last_name) }}" required autocomplete="off" class="mt-1 w-full adm-input">
    </div>
    <div class="md:col-span-2">
        <label class="adm-label" for="email">Email</label>
        <input id="email" name="email" type="email" maxlength="255" value="{{ old('email', $staff->email) }}" required autocomplete="off" class="mt-1 w-full adm-input" aria-describedby="email_help">
        <p id="email_help" class="adm-help">They log in with this address. It can't be one that already has a customer account.</p>
    </div>
</div>
<fieldset class="mt-6">
    <legend class="adm-label">Role</legend>
    <div class="mt-2 grid gap-2 md:grid-cols-3">
        @foreach (\App\Enums\Role::cases() as $role)
            <label class="flex cursor-pointer items-start gap-3 rounded-md border border-ink/15 p-3 hover:bg-sand/40">
                <input type="radio" name="role" value="{{ $role->value }}" required @checked(old('role', $staff->role?->value) === $role->value) class="mt-0.5 border-ink/30 text-ink focus:ring-ink">
                <span><span class="block text-sm font-semibold">{{ $role->label() }}</span><span class="block text-xs text-gray-500">{{ $role->description() }}</span></span>
            </label>
        @endforeach
    </div>
</fieldset>
