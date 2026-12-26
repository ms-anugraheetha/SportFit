<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Support\Input;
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
            'shop' => Setting::shop(),
            'whatsapp' => Setting::get('shop_whatsapp'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        if ($request->filled('shop_whatsapp')) {
            $request->merge(['shop_whatsapp' => Input::cleanPhone($request->input('shop_whatsapp'))]);
        }

        $data = $request->validate([
            'staff_order_email' => ['nullable', 'email', 'max:255'],
            'max_product_images' => ['required', 'integer', 'min:1', 'max:30'],
            'shop_name' => ['nullable', 'string', 'max:150'],
            'shop_address' => ['nullable', 'string', 'max:500'],
            'shop_phone' => ['nullable', 'string', 'max:50'],
            'shop_email' => ['nullable', 'email', 'max:255'],
            'shop_whatsapp' => ['nullable', 'string', 'regex:'.Input::INTERNATIONAL_PHONE_PATTERN],
        ], [
            'shop_whatsapp.regex' => 'Enter the WhatsApp number with digits only, for example +965 5000 0000.',
        ]);

        Setting::put('staff_order_email', $data['staff_order_email'] ?? null);
        Setting::put('max_product_images', (string) $data['max_product_images']);
        foreach (['shop_name', 'shop_address', 'shop_phone', 'shop_email', 'shop_whatsapp'] as $key) {
            Setting::put($key, $data[$key] ?? null);
        }

        return back()->with('success', 'Settings saved.');
    }
}
