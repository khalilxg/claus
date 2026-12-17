<?php

namespace Morched\Platform\Support;

use Illuminate\Support\Carbon;

/**
 * Linear license pricing: 1 year (365 days) = config year price.
 * All money is integer millimes (1 DT = 1000 millimes).
 */
final class LicensePricing
{
    public static function yearPriceMillimes(): int
    {
        return (int) config('morched.license.year_price_millimes', 1012000);
    }

    public static function minDays(): int
    {
        return (int) config('morched.license.min_days', 1);
    }

    public static function maxDays(): int
    {
        return (int) config('morched.license.max_days', 365);
    }

    public static function isValidDays(mixed $days): bool
    {
        return is_numeric($days)
            && (int) $days == $days
            && (int) $days >= self::minDays()
            && (int) $days <= self::maxDays();
    }

    /**
     * Price for a number of days, rounded half up to the nearest millime.
     */
    public static function priceMillimes(int $days): int
    {
        if (! self::isValidDays($days)) {
            throw new \InvalidArgumentException("Days must be between ".self::minDays()." and ".self::maxDays().'.');
        }

        // Integer math: round(days * year / 365) without floats.
        return intdiv(2 * $days * self::yearPriceMillimes() + 365, 730);
    }

    public static function format(int $millimes): string
    {
        return number_format($millimes / 1000, 3, '.', ' ').' DT';
    }

    /**
     * Renewing early never loses days: new expiry = max(now, current expiry) + days.
     */
    public static function newExpiry(?Carbon $currentExpiry, int $days, ?Carbon $now = null): Carbon
    {
        $now ??= Carbon::now();

        $start = ($currentExpiry && $currentExpiry->greaterThan($now)) ? $currentExpiry->copy() : $now->copy();

        return $start->addDays($days);
    }
}
