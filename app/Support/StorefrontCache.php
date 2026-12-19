<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Short-lived cache for what every storefront page reads (shop settings, footer pages, categories,
 * the homepage banner and shelves). Peak-hours readiness, part 3.
 *
 * Every key carries a version number; flush() bumps it, so all entries go stale at once on any cache
 * store (no tags needed). Any successful change in the admin panel flushes (FlushStorefrontCache
 * middleware), so admins see their edits immediately. Prices, stock and carts are never cached here,
 * except the homepage shelves, which can lag stock by up to SHELF_SECONDS.
 */
class StorefrontCache
{
    /** Backstop for data that only admins change. */
    public const LONG_SECONDS = 3600;

    /** Homepage banner and shelves: these include stock labels, so keep them short. */
    public const SHELF_SECONDS = 300;

    private const VERSION_KEY = 'storefront:version';

    public static function remember(string $key, int $seconds, Closure $callback): mixed
    {
        return Cache::remember(self::key($key), $seconds, $callback);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    private static function key(string $key): string
    {
        return 'storefront:'.self::version().':'.$key;
    }

    private static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
