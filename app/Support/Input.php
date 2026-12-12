<?php

namespace App\Support;

/**
 * Shared input rules and clean-up so every form validates people's details the same way.
 * Kuwait numbering: 8 digits after +965; mobiles start with 5, 6 or 9, landlines with 2.
 */
class Input
{
    /** Letters in any language (English or Arabic), spaces, dots, apostrophes and hyphens. */
    public const NAME_PATTERN = '/^[\p{L}\p{M}][\p{L}\p{M}\s.\'’\-]*$/u';

    /** Address lines: letters, digits and the usual punctuation, no markup characters. */
    public const ADDRESS_PATTERN = '/^[\p{L}\p{M}\p{N}\s.,#\/\'’()\-–:]+$/u';

    public const KUWAIT_PHONE_PATTERN = '/^(?:\+?965)?[2569]\d{7}$/';

    /** Any international number written with an optional + and 7-15 digits (contact forms). */
    public const INTERNATIONAL_PHONE_PATTERN = '/^\+?\d{7,15}$/';

    /** Remove the spaces, dashes, dots and brackets people type inside phone numbers. */
    public static function cleanPhone(?string $phone): string
    {
        return preg_replace('/[\s\-().]/', '', (string) $phone);
    }

    /** Last 8 digits of a Kuwait number, without the country code. */
    public static function kuwaitLocal(string $phone): string
    {
        return substr(preg_replace('/\D/', '', $phone), -8);
    }

    /** Trim and collapse repeated spaces. */
    public static function tidy(?string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $value));
    }

    /** Rules for a person's full name. */
    public static function nameRules(int $max = 150, bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'min:2', 'max:'.$max, 'regex:'.self::NAME_PATTERN];
    }

    /** Rules for one line of an address. */
    public static function addressRules(int $max = 255, bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'max:'.$max, 'regex:'.self::ADDRESS_PATTERN];
    }
}
