<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Sentry\CheckInStatus;
use Sentry\MonitorConfig;
use Sentry\MonitorSchedule;

use function Sentry\captureCheckIn;

/**
 * Tells Sentry that background work is running. The scheduler queues it and the worker runs it, so when either
 * one stops the signal stops, and Sentry sends an alert after two missed signals.
 */
class Heartbeat implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const MONITOR = 'background-work';

    public int $tries = 1;

    /** Signals never pile up behind a stopped worker. */
    public int $uniqueFor = 900;

    public function handle(): void
    {
        captureCheckIn(self::MONITOR, CheckInStatus::ok(), null, new MonitorConfig(
            MonitorSchedule::crontab('*/5 * * * *'),
            checkinMargin: 5,
            timezone: 'UTC',
            failureIssueThreshold: 2,
            recoveryThreshold: 1,
        ));
    }
}
