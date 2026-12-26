<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Validation\Rules\Password;

/**
 * One place for the password rules, used wherever a password is chosen (register, reset, account page,
 * first Owner command). Customers: 8+ characters. Staff: 12+. Both need a letter and a number and must
 * not appear in known data leaks.
 */
class PasswordRules
{
    public const CUSTOMER_MIN = 8;

    public const STAFF_MIN = 12;

    public static function customer(): Password
    {
        return self::build(self::CUSTOMER_MIN);
    }

    public static function staff(): Password
    {
        return self::build(self::STAFF_MIN);
    }

    /** The rules for an existing account, by role. */
    public static function for(User $user): Password
    {
        return $user->role === null ? self::customer() : self::staff();
    }

    /** Short help text shown under a "choose a password" box. */
    public static function hint(?User $user = null): string
    {
        return __('At least :min characters, with a letter and a number.', [
            'min' => $user?->role === null ? self::CUSTOMER_MIN : self::STAFF_MIN,
        ]);
    }

    /** Error messages in the visitor's language. Pass as the second argument of validate(). */
    public static function messages(): array
    {
        return [
            'password.min' => __('The password must be at least :min characters.'),
            'password.password.letters' => __('The password must include a letter.'),
            'password.password.numbers' => __('The password must include a number.'),
            'password.password.uncompromised' => __('This password has appeared in a data leak. Please choose a different one.'),
            'password.confirmed' => __('The two passwords do not match.'),
        ];
    }

    private static function build(int $min): Password
    {
        $rule = Password::min($min)->letters()->numbers();

        return config('sportfit.password_leak_check') ? $rule->uncompromised() : $rule;
    }
}
