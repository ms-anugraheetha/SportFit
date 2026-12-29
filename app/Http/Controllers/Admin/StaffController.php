<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StaffService;
use App\Services\TwoFactorService;
use App\Support\Input;
use App\Support\MailStatus;
use App\Support\PasswordRules;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Staff accounts. Owner only. Owners change their own details on their profile page, not here. */
class StaffController extends Controller
{
    public function __construct(private StaffService $service) {}

    public function index(): View
    {
        $staff = User::whereNotNull('role')->orderBy('first_name')->orderBy('id')->get()
            ->sortBy(fn (User $user) => $user->isActive() ? 0 : 1);   // people without access last

        return view('admin.staff.index', compact('staff'));
    }

    public function create(): View
    {
        return view('admin.staff.create', ['staff' => new User, 'canEmail' => MailStatus::canSend()]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$details, $role] = $this->details($request);
        $byLink = $request->validate([
            'sign_in' => ['required', Rule::in(MailStatus::canSend() ? ['link', 'temporary'] : ['temporary'])],
        ])['sign_in'] === 'link';

        $staff = $this->service->create($details, $role, $byLink ? null : $this->temporaryPassword($request));
        if ($byLink) {
            $this->service->sendPasswordLink($staff);
        }

        return redirect()->route('admin.staff.index')->with('success', $byLink
            ? "{$staff->name} added. We emailed them a link to choose a password."
            : "{$staff->name} added. Give them the temporary password; they choose their own when they log in.");
    }

    public function edit(Request $request, User $staff): View
    {
        $this->authorizeTarget($request, $staff);

        return view('admin.staff.edit', ['staff' => $staff, 'canEmail' => MailStatus::canSend()]);
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeTarget($request, $staff);
        [$details, $role] = $this->details($request, $staff);
        $this->service->update($staff, $details, $role);

        // A link carries the address it was sent to, so an earlier one stops working.
        $resend = $staff->wasChanged('email') && $staff->password === null;

        return $resend
            ? redirect()->route('admin.staff.edit', $staff)->with('success', 'Saved. The email address changed, so send them a new link below.')
            : redirect()->route('admin.staff.index')->with('success', "{$staff->name} saved.");
    }

    public function access(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeTarget($request, $staff);
        $active = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];
        $this->service->setActive($staff, $active);

        return redirect()->route('admin.staff.index')
            ->with('success', $active ? "{$staff->name} has access again." : "{$staff->name} no longer has access and is logged out.");
    }

    public function sendLink(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeTarget($request, $staff);
        abort_unless(MailStatus::canSend() && $staff->isActive(), 404);

        return $this->service->sendPasswordLink($staff)
            ? back()->with('success', "We emailed {$staff->email} a link to choose a password.")
            : back()->with('error', 'A link was sent less than a minute ago. Please wait a moment and try again.');
    }

    public function password(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeTarget($request, $staff);
        $this->service->setTemporaryPassword($staff, $this->temporaryPassword($request));

        return redirect()->route('admin.staff.index')
            ->with('success', "Temporary password set for {$staff->name}. Give it to them; they choose their own when they log in.");
    }

    /** For someone who lost their phone and their backup codes. */
    public function resetTwoFactor(Request $request, User $staff, TwoFactorService $twoFactor): RedirectResponse
    {
        $this->authorizeTarget($request, $staff);
        $twoFactor->reset($staff);

        return redirect()->route('admin.staff.index')
            ->with('success', "Second login step reset. {$staff->name} connects an authenticator app again at their next login.");
    }

    /** Customers are not staff, and nobody can lock themselves out here. */
    private function authorizeTarget(Request $request, User $staff): void
    {
        abort_if($staff->role === null, 404);
        abort_if($staff->is($request->user()), 403, 'Change your own details on your profile page.');
    }

    private function temporaryPassword(Request $request): string
    {
        return $request->validate(
            ['password' => ['required', 'string', PasswordRules::staff()]],
            PasswordRules::messages(),
        )['password'];
    }

    /** @return array{0: array{first_name: string, last_name: string, email: string}, 1: Role} */
    private function details(Request $request, ?User $staff = null): array
    {
        $request->merge([
            'first_name' => Input::tidy($request->input('first_name')),
            'last_name' => Input::tidy($request->input('last_name')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        // Customers and deleted accounts count too. A customer's account is never turned into a staff account:
        // anyone could have registered it with this address and would keep its password.
        $free = function (string $attribute, mixed $value, Closure $fail) use ($staff) {
            $taken = User::withTrashed()->whereRaw('lower(email) = ?', [$value])
                ->when($staff, fn ($query) => $query->whereKeyNot($staff->id))->exists();
            if ($taken) {
                $fail('This email already has a staff or customer account. Use a different one.');
            }
        };

        $data = $request->validate([
            'first_name' => Input::nameRules(100),
            'last_name' => Input::nameRules(100),
            'email' => ['required', 'string', 'email', 'max:255', $free],
            'role' => ['required', Rule::enum(Role::class)],
        ]);

        return [collect($data)->except('role')->all(), Role::from($data['role'])];
    }
}
