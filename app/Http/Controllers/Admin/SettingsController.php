<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Store settings. Owner only. */
class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'staffEmail' => Setting::get('staff_order_email'),
            'fallbackEmail' => User::where('role', 'owner')->orderBy('id')->value('email'),
            'maxImages' => Setting::get('max_product_images', config('sportfit.images.max_per_product')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_order_email' => ['nullable', 'email', 'max:255'],
            'max_product_images' => ['required', 'integer', 'min:1', 'max:30'],
        ]);

        Setting::put('staff_order_email', $data['staff_order_email'] ?? null);
        Setting::put('max_product_images', (string) $data['max_product_images']);

        return back()->with('success', 'Settings saved.');
    }
}
