<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

/** "Verify your email" link. Queued, so a slow mail server never holds up registration. */
class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    /** @param  string  $locale  Language of the email and of the page its link opens. */
    public function __construct(string $locale)
    {
        $this->locale($locale);
    }

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Verify your email address'))
            ->view('emails.account-link', [
                'heading' => __('Verify your email address'),
                'intro' => __('Please press the button to confirm that this email address is yours.'),
                'button' => __('Verify your email'),
                'url' => $url,
                'expiry' => __('This link expires in :count minutes.', ['count' => config('auth.verification.expire', 60)]),
                'ignore' => __('If you did not create an account, you can ignore this email.'),
            ]);
    }

    protected function verificationUrl($notifiable): string
    {
        // The queue worker has no page language, so the link names it.
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(config('auth.verification.expire', 60)), [
            'locale' => $this->locale,
            'id' => $notifiable->getKey(),
            'hash' => sha1($notifiable->getEmailForVerification()),
        ]);
    }
}
