<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Support\Facades\RateLimiter;
use PDOException;
use Sentry\Event;
use Sentry\EventHint;
use Throwable;

/** The last step before an error is sent to Sentry (config/sentry.php): what is sent, and without customer details. */
class ErrorReport
{
    /** The error of a background job that will be tried again. */
    private static ?Throwable $willRetry = null;

    /** Listener: a job failed. Laravel reports the error right after this event. */
    public static function jobFailed(JobExceptionOccurred $event): void
    {
        self::$willRetry = $event->job->hasFailed() ? null : $event->exception;
    }

    public static function beforeSend(Event $event, ?EventHint $hint = null): ?Event
    {
        $error = $hint?->exception;

        // One alert when a job gives up, none for a hiccup that the next try fixes.
        if ($error !== null && $error === self::$willRetry) {
            return null;
        }

        if ($error !== null && self::isFlood($error)) {
            return null;
        }

        // A page error repeats the message of the database error inside it, so replace it wherever it appears.
        for ($database = []; $error !== null; $error = $error->getPrevious()) {
            if ($safe = self::withoutDatabaseValues($error)) {
                $database[$error->getMessage()] = $safe;
            }
        }

        foreach ($event->getExceptions() as $entry) {
            $entry->setValue(self::clean(strtr($entry->getValue(), $database)));
        }

        if ($event->getMessage() !== null) {
            $event->setMessage(self::clean($event->getMessage()));
        }

        $event->setUser(null);
        $event->setTransaction($event->getTransaction() === null ? null : self::clean($event->getTransaction()));
        $event->setRequest(array_filter([
            'method' => $event->getRequest()['method'] ?? null,
            'url' => self::clean(strtok((string) ($event->getRequest()['url'] ?? ''), '?') ?: ''),
        ]));

        return $event;
    }

    /** The same error at most 20 times an hour: an outage on a busy evening must not use up the month's free alerts. */
    private static function isFlood(Throwable $error): bool
    {
        try {
            return ! RateLimiter::attempt('error-alert:'.sha1($error::class.$error->getFile().$error->getLine()), 20, fn () => true, 3600);
        } catch (Throwable) {
            return false;   // the cache is down too: send it
        }
    }

    /** Database errors quote the row they failed on (name, phone, address), so only the code and the statement stay. */
    private static function withoutDatabaseValues(?Throwable $error): ?string
    {
        return match (true) {
            $error instanceof QueryException => 'Database error '.$error->getCode().' in: '.$error->getSql(),
            $error instanceof PDOException => 'Database error '.$error->getCode(),
            default => null,
        };
    }

    /** Hides email addresses, phone numbers and the private codes in order, password and verification links. */
    public static function clean(string $text): string
    {
        return preg_replace([
            '/[^\s<>"\'=:;,()\/]+(?:@|%40)[^\s<>"\'=:;,()\/]+/u',
            '/\+?\d(?:[ -]?\d){7,}/',
            '/[A-Za-z0-9]{40,}/',
        ], '[hidden]', $text) ?? '[hidden]';
    }
}
