<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/** Sent to a new staff member, who chooses their own password through the link. English, like the admin panel. */
class StaffInvitationNotification extends ResetPasswordNotification
{
    public function __construct(#[\SensitiveParameter] string $token)
    {
        parent::__construct($token, 'en');
    }

    protected function buildMailMessage($url): MailMessage
    {
        $days = intdiv(config('auth.passwords.'.User::INVITE_BROKER.'.expire'), 60 * 24);

        return (new MailMessage)
            ->subject('Your '.config('app.name').' staff account')
            ->view('emails.account-link', [
                'heading' => 'Your '.config('app.name').' staff account',
                'intro' => 'A staff account has been created for you. Choose your password, then log in at '.route('admin.dashboard').'.',
                'button' => 'Choose your password',
                'url' => $url,
                'expiry' => "This link works for {$days} days.",
                'ignore' => 'If you did not expect this, you can ignore this email.',
            ]);
    }
}
