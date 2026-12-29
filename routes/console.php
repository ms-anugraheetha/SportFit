<?php

use App\Jobs\Heartbeat;
use App\Services\PaymentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('payments:expire-holds', function (PaymentService $payments) {
    $this->info($payments->expireHolds().' unpaid order(s) cancelled and their stock released.');
})->purpose('Cancel unpaid online orders whose stock hold has run out');

Artisan::command('payments:reconcile', function (PaymentService $payments) {
    $this->info($payments->reconcile().' pending payment(s) updated from the gateway.');
})->purpose('Ask the gateway about pending online payments (covers missed webhooks)');

Schedule::command('payments:expire-holds')->everyMinute()->withoutOverlapping();
Schedule::command('payments:reconcile')->everyFiveMinutes()->withoutOverlapping();

// Product imports: uploaded files and row details are removed after ProductImport::KEEP_DAYS (30) days.
Schedule::command('model:prune', ['--model' => [\App\Models\ProductImport::class]])->daily()->withoutOverlapping();

// Error alerts: a signal that the scheduler and the worker are both running.
Schedule::job(new Heartbeat)->everyFiveMinutes()->when(fn () => filled(config('sentry.dsn')));

// Nightly database copy, 4 AM in Kuwait. The 5 and 6 AM runs are retries: they do nothing if the copy is already stored.
Schedule::command('sportfit:backup-database')->cron('0 4-6 * * *')->timezone('Asia/Kuwait')
    ->withoutOverlapping(60)->when(fn () => filled(config('backup.disk')));
