<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * "Reset your password" link. Queued, so the page answers equally fast whether or not the account exists.
 * Encrypted in the queue, because the job carries a working reset token.
 */
class ResetPasswordNotification extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /** @param  string  $locale  Language of the email and of the page its link opens. */
    public function __construct(#[\SensitiveParameter] string $token, string $locale)
    {
        parent::__construct($token);
        $this->locale($locale);
    }

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Reset your password'))
            ->view('emails.account-link', [
                'heading' => __('Reset your password'),
                'intro' => __('We received a request to reset the password of your account.'),
                'button' => __('Reset Password'),
                'url' => $url,
                'expiry' => __('This link expires in :count minutes.', ['count' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire')]),
                'ignore' => __('If you did not ask for this, you can ignore this email. Your password stays the same.'),
            ]);
    }

    protected function resetUrl($notifiable): string
    {
        // The queue worker has no page language, so the link names it.
        return route('password.reset', [
            'locale' => $this->locale,
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }
}
