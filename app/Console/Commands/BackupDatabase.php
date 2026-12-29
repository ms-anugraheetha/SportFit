<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Saves the whole PostgreSQL database as one file on the backup disk, one file per day (Kuwait time).
 * If today's copy is already there it does nothing, so the scheduler can simply run it again as a retry.
 * A failure is thrown, so it reaches the error alerts. Older copies are removed only after a new one is safely stored.
 */
class BackupDatabase extends Command
{
    public const FOLDER = 'database';

    protected $signature = 'sportfit:backup-database';

    protected $description = 'Store a copy of the database on the private backup disk (one a day)';

    public function handle(): int
    {
        if (blank(config('backup.disk'))) {
            $this->warn('Backups are off: BACKUP_DISK is not set.');

            return self::SUCCESS;
        }

        $disk = Storage::disk(config('backup.disk'));
        $path = self::FOLDER.'/sportfit-'.now('Asia/Kuwait')->format('Y-m-d').'.dump';

        if ($disk->exists($path)) {
            $this->info("Today's copy is already stored: {$path}");

            return self::SUCCESS;
        }

        $file = tempnam(sys_get_temp_dir(), 'backup');   // readable by this user only

        try {
            $this->dump($file);
            $this->store($disk, $path, $file);
        } finally {
            @unlink($file);
        }

        $removed = $this->removeOld($disk);
        $this->info("Stored {$path}. Older copies removed: {$removed}.");

        return self::SUCCESS;
    }

    private function dump(string $file): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Database backup failed: only PostgreSQL can be backed up.');
        }

        // The password goes through the environment, never the command line, where other processes could read it.
        $env = array_filter([
            'PGHOST' => $connection->getConfig('host'),
            'PGPORT' => (string) $connection->getConfig('port'),
            'PGDATABASE' => $connection->getConfig('database'),
            'PGUSER' => $connection->getConfig('username'),
            'PGPASSWORD' => $connection->getConfig('password'),
            'PGSSLMODE' => $connection->getConfig('sslmode'),
            'PGCONNECT_TIMEOUT' => '15',
        ], filled(...));

        $this->runTool(['pg_dump', '--format=custom', '--no-owner', '--no-acl', '--no-password', "--file={$file}"], $env);
        $this->runTool(['pg_restore', '--list', $file], []);   // the file can be read back
    }

    private function runTool(array $command, array $env): void
    {
        $result = Process::timeout(900)->env($env)->run($command);

        if ($result->failed()) {
            throw new RuntimeException("Database backup failed: {$command[0]}: ".mb_substr(trim($result->errorOutput()), 0, 500));
        }
    }

    private function store(Filesystem $disk, string $path, string $file): void
    {
        $stream = fopen($file, 'rb');

        try {
            $stored = $disk->writeStream($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        clearstatcache(true, $file);
        if (! $stored || $disk->size($path) !== filesize($file)) {
            throw new RuntimeException('Database backup failed: the stored copy is missing or incomplete.');
        }
    }

    /** Counts copies instead of days, so if backups ever stop working the last good ones are kept. */
    private function removeOld(Filesystem $disk): int
    {
        $old = collect($disk->files(self::FOLDER))
            ->filter(fn (string $path) => preg_match('/\/sportfit-\d{4}-\d{2}-\d{2}\.dump$/', $path) === 1)
            ->sortDesc()
            ->slice(config('backup.keep'))
            ->values();

        if ($old->isNotEmpty()) {
            $disk->delete($old->all());
        }

        return $old->count();
    }
}
