<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** The nightly copy of the database. pg_dump is faked here; the real one is checked by the restore practice. */
class BackupDatabaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'backup.disk' => 'r2-backups',
            'database.default' => 'pgsql',
            'database.connections.pgsql.url' => 'postgresql://shop:s3cret@db.internal:5433/shopdb',
        ]);
        Storage::fake('r2-backups');
        $this->travelTo('2026-12-30 22:30:00');   // already 31 December in Kuwait
    }

    private function fakeTools(int $dumpExit = 0, int $readExit = 0): void
    {
        Process::fake(function ($process) use ($dumpExit, $readExit) {
            if ($process->command[0] === 'pg_restore') {
                return Process::result(exitCode: $readExit, errorOutput: 'not a valid archive');
            }
            if ($dumpExit === 0) {
                file_put_contents(substr(end($process->command), strlen('--file=')), 'the database');
            }

            return Process::result(exitCode: $dumpExit, errorOutput: 'connection refused');
        });
    }

    public function test_stores_one_copy_named_after_the_day_in_kuwait(): void
    {
        $this->fakeTools();

        $this->artisan('sportfit:backup-database')->assertSuccessful();

        Storage::disk('r2-backups')->assertExists('database/sportfit-2026-12-31.dump', 'the database');
        Process::assertRan(fn ($process) => $process->command[0] === 'pg_dump'
            && $process->environment['PGHOST'] === 'db.internal'
            && $process->environment['PGPORT'] === '5433'
            && $process->environment['PGDATABASE'] === 'shopdb'
            && $process->environment['PGPASSWORD'] === 's3cret'
            && ! str_contains(implode(' ', $process->command), 's3cret'));
    }

    public function test_a_second_run_on_the_same_day_does_nothing(): void
    {
        $this->fakeTools();
        Storage::disk('r2-backups')->put('database/sportfit-2026-12-31.dump', 'first copy');

        $this->artisan('sportfit:backup-database')->assertSuccessful();

        Process::assertNothingRan();
        Storage::disk('r2-backups')->assertExists('database/sportfit-2026-12-31.dump', 'first copy');
    }

    public function test_keeps_the_newest_thirty_copies_and_leaves_other_files_alone(): void
    {
        $this->fakeTools();
        $disk = Storage::disk('r2-backups');
        foreach (range(1, 32) as $day) {
            $disk->put('database/sportfit-'.now('Asia/Kuwait')->subDays($day)->format('Y-m-d').'.dump', 'old');
        }
        $disk->put('database/before-big-change.dump', 'made by hand');

        $this->artisan('sportfit:backup-database')->assertSuccessful();

        $this->assertCount(31, $disk->files('database'));   // 30 copies and the file made by hand
        $disk->assertExists(['database/sportfit-2026-12-31.dump', 'database/sportfit-2026-12-02.dump', 'database/before-big-change.dump']);
        $disk->assertMissing('database/sportfit-2026-12-01.dump');
    }

    public function test_a_failed_or_unreadable_dump_is_an_error_and_removes_nothing(): void
    {
        config(['backup.keep' => 1]);
        $disk = Storage::disk('r2-backups');
        $disk->put('database/sportfit-2026-12-28.dump', 'old');
        $disk->put('database/sportfit-2026-12-29.dump', 'old');

        foreach ([[1, 0, 'pg_dump: connection refused'], [0, 1, 'pg_restore: not a valid archive']] as [$dump, $read, $message]) {
            $this->fakeTools($dump, $read);
            try {
                $this->artisan('sportfit:backup-database')->run();
                $this->fail('The failure was not reported.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
                $this->assertStringNotContainsString('s3cret', $e->getMessage());
            }
        }

        $this->assertCount(2, $disk->files('database'));
    }

    public function test_does_nothing_while_no_backup_disk_is_set(): void
    {
        $this->fakeTools();
        config(['backup.disk' => null]);

        $this->artisan('sportfit:backup-database')->assertSuccessful();

        Process::assertNothingRan();
    }

    public function test_runs_at_night_in_kuwait_only_while_switched_on(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains((string) $event->command, 'sportfit:backup-database'));

        $this->assertNotNull($event);
        $this->travelTo('2026-12-31 01:00:00');   // 4 AM in Kuwait
        $this->assertTrue($event->isDue(app()));
        $this->assertTrue($event->filtersPass(app()));
        $this->travelTo('2026-12-31 04:00:00');   // 7 AM in Kuwait
        $this->assertFalse($event->isDue(app()));

        config(['backup.disk' => null]);
        $this->assertFalse($event->filtersPass(app()));
    }
}
