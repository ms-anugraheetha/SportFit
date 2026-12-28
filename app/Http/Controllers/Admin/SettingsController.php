<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Input;
use App\Support\Money;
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
            'fallbackEmail' => Setting::ownerEmail(),
            'maxImages' => Setting::get('max_product_images', config('sportfit.images.max_per_product')),
            'shop' => Setting::shop(),
            'whatsapp' => Setting::get('shop_whatsapp'),
            'hours' => Setting::get('shop_hours'),
            'hoursAr' => Setting::get('shop_hours_ar'),
            'freeDeliveryFrom' => Setting::freeDeliveryFrom(),
            'quotesEnabled' => Setting::quotesEnabled(),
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
            'shop_hours' => ['nullable', 'string', 'max:300'],
            'shop_hours_ar' => ['nullable', 'string', 'max:300'],
            'free_delivery_from' => ['nullable', 'decimal:0,3', 'min:0.001', 'max:100000'],
            'quotes_enabled' => ['nullable', 'boolean'],
        ], [
            'free_delivery_from.*' => 'Enter an amount in KWD above 0, with up to 3 decimals, or leave it empty to turn free delivery off.',
            'shop_whatsapp.regex' => 'Enter the WhatsApp number with digits only, for example +965 5000 0000.',
        ]);

        Setting::put('staff_order_email', $data['staff_order_email'] ?? null);
        Setting::put('max_product_images', (string) $data['max_product_images']);
        foreach (['shop_name', 'shop_address', 'shop_phone', 'shop_email', 'shop_whatsapp', 'shop_hours', 'shop_hours_ar'] as $key) {
            Setting::put($key, $data[$key] ?? null);
        }

        Setting::put('free_delivery_from_minor', filled($data['free_delivery_from'] ?? null) ? (string) Money::toMinor($data['free_delivery_from']) : null);
        Setting::put('quotes_enabled', $request->boolean('quotes_enabled') ? '1' : '0');

        return back()->with('success', 'Settings saved.');
    }
}
