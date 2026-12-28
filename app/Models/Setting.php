<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Support\Input;
use App\Support\StorefrontCache;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['setting_key', 'setting_value'];

    /** Read an admin-editable setting, falling back to a default. */
    public static function get(string $key, mixed $default = null): mixed
    {
        // All settings in one cached read: every storefront page prints the shop details.
        $all = StorefrontCache::remember('settings', StorefrontCache::LONG_SECONDS,
            fn () => static::pluck('setting_value', 'setting_key')->all());

        return $all[$key] ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
        StorefrontCache::flush();
    }

    /** Where staff alerts go: the Owner-set address, otherwise the login email of the first Owner with access. */
    public static function staffEmail(): ?string
    {
        return static::get('staff_order_email')
            ?: static::ownerEmail();
    }

    public static function ownerEmail(): ?string
    {
        return User::where('role', 'owner')->active()->orderBy('id')->value('email');
    }

    /** Shop details printed on invoices (Owner edits them in Settings). */
    public static function shop(): array
    {
        return [
            'name' => static::get('shop_name') ?: config('app.name'),
            'address' => static::get('shop_address'),
            'phone' => static::get('shop_phone'),
            'email' => static::get('shop_email'),
        ];
    }

    /** Opening hours for the contact page in the visitor's language: Arabic falls back to English. Null when not set. */
    public static function shopHours(): ?string
    {
        return (app()->getLocale() === 'ar' ? static::get('shop_hours_ar') : null) ?: static::get('shop_hours');
    }

    /** Quote requests ("Get a quote", the Commercial links). Off unless the Owner switches them on in Settings. */
    public static function quotesEnabled(): bool
    {
        return static::get('quotes_enabled') === '1';
    }

    /** Products total (in fils) from which delivery is free in every area, or null when there is no free delivery. */
    public static function freeDeliveryFrom(): ?int
    {
        $amount = (int) static::get('free_delivery_from_minor');

        return $amount > 0 ? $amount : null;
    }

    /** WhatsApp chat link for the support button, or null when no number is set. */
    public static function whatsappUrl(): ?string
    {
        $digits = ltrim(preg_replace('/\D/', '', (string) static::get('shop_whatsapp')), '0');

        // wa.me needs the country code: 8 digits is a Kuwait number typed without it.
        return $digits === '' ? null : 'https://wa.me/'.(strlen($digits) === 8 ? '965'.$digits : $digits);
    }

    /** Call link for the support button. The shop phone is free text, so the first number in it is used. */
    public static function telUrl(): ?string
    {
        if (! preg_match('/\+?\d[\d\s\-().]{4,}\d/', (string) static::get('shop_phone'), $match)) {
            return null;
        }

        return 'tel:'.Input::cleanPhone($match[0]);
    }
}
