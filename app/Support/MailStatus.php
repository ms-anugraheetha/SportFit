<?php

namespace App\Support;

/** Whether emails really leave the site. The "log" and "array" mailers only record them. */
class MailStatus
{
    public static function canSend(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }
}
