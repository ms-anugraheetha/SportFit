<?php

namespace App\Jobs;

use App\Models\ProductImport;
use App\Services\ProductImport\ProductImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/** Runs a previewed product import on the queue worker, so a large file never times out a page. */
class RunProductImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** One attempt: the service records row-level failures itself, and a retry would find the slice already claimed. */
    public int $tries = 1;

    /** Each job handles a slice of about 45 seconds, well inside the queue's 90-second retry window. */
    public int $timeout = 85;

    public function __construct(public int $importId, public int $batch = 0)
    {
    }

    public function handle(ProductImportService $imports): void
    {
        $imports->run($this->importId, $this->batch);
    }

    public function failed(?Throwable $exception): void
    {
        ProductImport::whereKey($this->importId)->where('batch', $this->batch + 1)->whereIn('status', ['queued', 'running'])->update([
            'status' => 'failed',
            'finished_at' => now(),
            'error_message' => 'The import could not finish (it may have run out of time). Rows already saved stay saved; import the file again to finish the rest.',
        ]);
    }
}
