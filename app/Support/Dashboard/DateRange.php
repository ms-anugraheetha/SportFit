<?php

namespace App\Support\Dashboard;

use Carbon\CarbonImmutable;

/**
 * A reporting window plus the equivalent window just before it.
 *
 * Boundaries are the shop's local midnight (config sportfit.display_timezone, Kuwait), not UTC.
 * Database timestamps are UTC, so use `fromUtc()` / `toUtc()` etc. when querying.
 * The window runs from its start up to "now"; the previous window starts one period earlier and covers
 * the SAME elapsed time, so "today so far" is compared with "yesterday up to the same time".
 */
final class DateRange
{
    public const PERIODS = ['today' => 'Today', '7d' => '7 days', '30d' => '30 days', '12m' => '12 months'];

    /** How a period's trend may be grouped. A period is never re-filtered by this, only its buckets change. */
    public const GROUPS = ['today' => ['hour'], '7d' => ['day'], '30d' => ['day', 'week', 'month'], '12m' => ['day', 'week', 'month']];

    public const GROUP_LABELS = ['hour' => 'Hourly', 'day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'];

    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly CarbonImmutable $prevFrom,
        public readonly CarbonImmutable $prevTo,
        public readonly string $bucket,   // hour | day | week | month
        public readonly string $key,
    ) {
    }

    public static function timezone(): string
    {
        return config('sportfit.display_timezone');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone());
    }

    /** Selectable analytics period: today, 7d, 30d or 12m (anything else falls back to 30d). */
    public static function forPeriod(string $key, ?CarbonImmutable $now = null): self
    {
        $now ??= self::now();
        $today = $now->startOfDay();

        return match ($key) {
            'today' => self::make($today, $now, $today->subDay(), 'hour', 'today'),
            '7d' => self::make($today->subDays(6), $now, $today->subDays(13), 'day', '7d'),
            '12m' => self::make($today->startOfMonth()->subMonthsNoOverflow(11), $now, $today->startOfMonth()->subMonthsNoOverflow(23), 'month', '12m'),
            default => self::make($today->subDays(29), $now, $today->subDays(59), 'day', '30d'),
        };
    }

    /** "To date" windows for the headline cards: today, week (starts on config sportfit.week_starts_on) or month. */
    public static function toDate(string $kind, ?CarbonImmutable $now = null): self
    {
        $now ??= self::now();

        return match ($kind) {
            'week' => self::weekToDate($now),
            'month' => self::make($now->startOfMonth(), $now, $now->startOfMonth()->subMonthNoOverflow(), 'day', 'month'),
            default => self::make($now->startOfDay(), $now, $now->startOfDay()->subDay(), 'hour', 'today'),
        };
    }

    private static function weekToDate(CarbonImmutable $now): self
    {
        $from = $now->startOfWeek((int) config('sportfit.week_starts_on', 0));

        return self::make($from, $now, $from->subWeek(), 'day', 'week');
    }

    private static function make(CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $prevFrom, string $bucket, string $key): self
    {
        $elapsed = $to->getTimestamp() - $from->getTimestamp();
        $prevTo = $prevFrom->addSeconds($elapsed);
        if ($prevTo->greaterThan($from)) {
            $prevTo = $from;
        }

        return new self($from, $to, $prevFrom, $prevTo, $bucket, $key);
    }

    /** The groupings offered for this period, natural one first. */
    public function allowedGroups(): array
    {
        return self::GROUPS[$this->key] ?? [$this->bucket];
    }

    /** Same window, grouped as requested when that grouping is allowed for it (otherwise unchanged). */
    public function grouped(?string $group): self
    {
        if ($group === null || $group === $this->bucket || ! in_array($group, $this->allowedGroups(), true)) {
            return $this;
        }

        return new self($this->from, $this->to, $this->prevFrom, $this->prevTo, $group, $this->key);
    }

    /** The equivalent earlier window as a range of its own (same grouping), for overlaying previous-period charts. */
    public function previous(): self
    {
        return new self($this->prevFrom, $this->prevTo, $this->prevFrom, $this->prevTo, $this->bucket, $this->key);
    }

    private static function weekStart(): int
    {
        return (int) config('sportfit.week_starts_on', 0);
    }

    public function fromUtc(): CarbonImmutable { return $this->from->utc(); }
    public function toUtc(): CarbonImmutable { return $this->to->utc(); }
    public function prevFromUtc(): CarbonImmutable { return $this->prevFrom->utc(); }
    public function prevToUtc(): CarbonImmutable { return $this->prevTo->utc(); }

    /** Every bucket key in the window, oldest first, so charts show zero-sales periods too. */
    public function bucketKeys(): array
    {
        $keys = [];
        $step = match ($this->bucket) { 'hour' => '1 hour', 'week' => '1 week', 'month' => '1 month', default => '1 day' };
        $format = self::keyFormat($this->bucket);
        $cursor = match ($this->bucket) {
            'hour' => $this->from->startOfHour(),
            'week' => $this->from->startOfWeek(self::weekStart()),
            'month' => $this->from->startOfMonth(),
            default => $this->from->startOfDay(),
        };

        while ($cursor->lessThanOrEqualTo($this->to)) {
            $keys[] = $cursor->format($format);
            $cursor = $cursor->modify('+'.$step);
        }

        return $keys;
    }

    public static function keyFormat(string $bucket): string
    {
        return match ($bucket) { 'hour' => 'Y-m-d H', 'month' => 'Y-m', default => 'Y-m-d' };
    }

    public function labelFor(string $key): string
    {
        return match ($this->bucket) {
            'hour' => substr($key, 11).':00',
            'month' => CarbonImmutable::createFromFormat('Y-m', $key)->format("M 'y"),
            default => CarbonImmutable::createFromFormat('Y-m-d', $key)->format('j M'),
        };
    }

    public function title(): string
    {
        return self::PERIODS[$this->key] ?? $this->key;
    }
}
