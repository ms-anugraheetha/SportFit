<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\StaffInvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Staff accounts, managed by the Owner. Accounts are switched off, never deleted, so order history keeps its names. */
class StaffService
{
    /** @param  string|null  $temporaryPassword  Null: the person has no password until they use the emailed link. */
    public function create(array $details, Role $role, #[\SensitiveParameter] ?string $temporaryPassword): User
    {
        $staff = new User($details + ['password' => $temporaryPassword, 'status' => User::ACTIVE]);
        $staff->forceFill([
            'role' => $role,
            'email_verified_at' => now(),   // the Owner vouches for the address
            'must_change_password' => $temporaryPassword !== null,
        ])->save();

        return $staff;
    }

    public function update(User $staff, array $details, Role $role): void
    {
        DB::transaction(function () use ($staff, $details, $role) {
            if ($role !== Role::Owner) {
                $this->keepOneOwner($staff);
            }
            $staff->fill($details)->forceFill(['role' => $role])->save();
        });
    }

    public function setActive(User $staff, bool $active): void
    {
        DB::transaction(function () use ($staff, $active) {
            if (! $active) {
                $this->keepOneOwner($staff);
            }
            $staff->update(['status' => $active ? User::ACTIVE : User::INACTIVE]);
        });
    }

    /** Replaces their password and logs them out everywhere. */
    public function setTemporaryPassword(User $staff, #[\SensitiveParameter] string $password): void
    {
        $staff->forceFill([
            'password' => $password,
            'must_change_password' => true,
            'remember_token' => Str::random(60),
        ])->save();
    }

    /** False when a link was sent less than a minute ago. */
    public function sendPasswordLink(User $staff): bool
    {
        $status = Password::broker($staff->passwordBroker())->sendResetLink(
            ['email' => $staff->email],
            // People who already chose a password get the normal reset email.
            $staff->password === null ? fn (User $user, string $token) => $user->notify(new StaffInvitationNotification($token)) : null,
        );

        return $status === Password::RESET_LINK_SENT;
    }

    /** Two Owners acting on each other at the same moment must not leave the shop without one. */
    private function keepOneOwner(User $staff): void
    {
        $owners = User::where('role', Role::Owner)->active()->orderBy('id')->lockForUpdate()->pluck('id');

        if ($owners->contains($staff->id) && $owners->count() === 1) {
            throw ValidationException::withMessages(['role' => 'There must always be one Owner with access.']);
        }
    }
}
