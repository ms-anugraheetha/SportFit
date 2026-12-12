<?php

namespace App\Support;

class Money
{
    /**
     * Format an amount stored in minor units (fils) for display, e.g. 12500 -> "KWD 12.500".
     * Arabic shows the currency after the amount.
     */
    public static function format(?int $minor, bool $withCurrency = true): string
    {
        $amount = number_format(
            ($minor ?? 0) / config('sportfit.currency.minor_units'),
            config('sportfit.currency.decimals'),
            '.',
            ','
        );

        if (! $withCurrency) {
            return $amount;
        }

        $symbol = __(config('sportfit.currency.code'));

        return in_array(app()->getLocale(), config('sportfit.rtl_locales'), true)
            ? $amount.' '.$symbol
            : $symbol.' '.$amount;
    }

    /**
     * Plain number for form fields, without thousands separators: 12500 -> "12.500".
     */
    public static function toInput(?int $minor): string
    {
        return number_format(
            ($minor ?? 0) / config('sportfit.currency.minor_units'),
            config('sportfit.currency.decimals'),
            '.',
            ''
        );
    }

    /**
     * Convert a decimal amount typed by an admin (12.5) into minor units (12500).
     */
    public static function toMinor(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * config('sportfit.currency.minor_units'));
    }
}
