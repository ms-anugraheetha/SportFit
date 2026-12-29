<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The second login step: connecting an app, typing its code at login, and managing it afterwards. */
class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $service) {}

    /** The step itself: connect an app the first time, after that type a code. */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $this->service->required($user) || $this->service->passed($user)) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->hasTwoFactor()) {
            return view('admin.two-factor.verify');
        }

        $secret = $this->service->pendingSecret();
        $link = $this->service->appLink($user, $secret);

        return view('admin.two-factor.setup', [
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'link' => $link,
            'qrCode' => $this->service->qrCode($link),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        abort_if($request->user()->hasTwoFactor(), 403);

        return $this->showCodes($this->service->enable($request->user(), $this->code($request)));
    }

    public function verify(Request $request): RedirectResponse
    {
        if (! $request->user()->hasTwoFactor()) {
            return redirect()->route('admin.two-factor.show');
        }
        $this->service->pass($request->user(), $this->code($request));

        return redirect()->intended(route('admin.dashboard'));
    }

    /** Backup codes right after they were made. They cannot be shown again. */
    public function codes(): View|RedirectResponse
    {
        return session()->has('backup_codes')
            ? view('admin.two-factor.codes', ['codes' => session('backup_codes')])
            : redirect()->route('admin.two-factor.edit');
    }

    public function edit(Request $request): View|RedirectResponse
    {
        return $request->user()->hasTwoFactor()
            ? view('admin.two-factor.edit', ['codesLeft' => count($request->user()->two_factor_backup_codes ?? [])])
            : redirect()->route('admin.dashboard');   // switched off on a developer's computer
    }

    /** New backup codes, or a new phone. Both ask for a code, in case someone finds the computer unlocked. */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasTwoFactor(), 403);
        $newPhone = $request->validate(['change' => ['required', 'in:codes,phone']])['change'] === 'phone';
        $this->service->check($user, $this->code($request));

        if ($newPhone) {
            $this->service->reset($user);

            return redirect()->route('admin.two-factor.show');
        }

        return $this->showCodes($this->service->replaceBackupCodes($user));
    }

    private function showCodes(array $codes): RedirectResponse
    {
        return redirect()->route('admin.two-factor.codes')->with('backup_codes', $codes);
    }

    private function code(Request $request): string
    {
        return $request->validate(
            ['code' => ['required', 'string', 'max:20']],
            ['code.required' => 'Type the code from your app.'],
        )['code'];
    }
}
