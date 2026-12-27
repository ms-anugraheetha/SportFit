<?php

namespace App\Support;

use App\Models\Area;
use App\Models\Setting;

/** What delivery costs: the area's fee, or nothing once the products total reaches the Owner's free-delivery amount. */
final class DeliveryFee
{
    public static function isFree(int $subtotalMinor): bool
    {
        $from = Setting::freeDeliveryFrom();

        return $from !== null && $subtotalMinor >= $from;
    }

    public static function for(Area $area, int $subtotalMinor): int
    {
        return self::isFree($subtotalMinor) ? 0 : $area->fee_minor;
    }

    /** How much more to add for free delivery; null when it is off or already reached. */
    public static function missing(int $subtotalMinor): ?int
    {
        $from = Setting::freeDeliveryFrom();

        return $from !== null && $subtotalMinor < $from ? $from - $subtotalMinor : null;
    }
}
