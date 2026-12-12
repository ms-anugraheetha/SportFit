<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = ['setting_key', 'setting_value'];

    /** Read an admin-editable setting, falling back to a default. */
    public static function get(string $key, mixed $default = null): mixed
    {
        return static::where('setting_key', $key)->value('setting_value') ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
    }

    /** Where staff alerts go: the Owner-set address, otherwise the first Owner's login email. */
    public static function staffEmail(): ?string
    {
        return static::get('staff_order_email')
            ?: User::where('role', 'owner')->orderBy('id')->value('email');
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
}
