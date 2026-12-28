<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Notifications\EmailChangedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('profile.edit', [
            'user' => $user,
            'ordersCount' => $user->orders()->count(),
            'wishlistCount' => $user->wishlists()->count(),
            'defaultAddress' => $user->addresses()->with('area')->where('is_default', true)->first(),
            'recentOrders' => $user->orders()->latest('id')->limit(3)->get(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $oldEmail = $request->user()->email;
        $request->user()->fill($request->safe()->except('current_password'));

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        if ($request->user()->wasChanged('email')) {
            $request->user()->sendEmailVerificationNotification();
            Notification::route('mail', $oldEmail)->notify(new EmailChangedNotification(app()->getLocale()));
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the customer's account. Staff accounts are switched off by the Owner (Admin > Staff), never deleted:
     * the only Owner could otherwise leave the shop with nobody in charge.
     */
    public function destroy(Request $request): RedirectResponse
    {
        abort_if($request->user()->role !== null, 403);

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        // Saved addresses are personal data: remove them for good (orders keep their own copy).
        $user->addresses()->forceDelete();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
