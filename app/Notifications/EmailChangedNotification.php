<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Warns the previous address that the account's login email was changed, in case the owner of the account did not do it. */
class EmailChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  string  $locale  Language of the email and of the page its link opens. */
    public function __construct(string $locale)
    {
        $this->locale($locale);
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your email address was changed'))
            ->view('emails.account-link', [
                'heading' => __('Your email address was changed'),
                'intro' => __('The email address you use to log in to your :shop account was changed. This address no longer works for logging in.', ['shop' => config('app.name')]),
                'button' => __('Contact us'),
                // The queue worker has no page language, so the link names it.
                'url' => route('enquiries.create', ['locale' => $this->locale]),
                'expiry' => __('If you did not make this change, contact us right away.'),
                'ignore' => __('If you made this change, you can ignore this email.'),
            ]);
    }
}
