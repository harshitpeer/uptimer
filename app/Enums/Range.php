<?php

namespace App\Enums;

enum Range: string
{
    case Day = '24h';
    case Week = '7d';
    case Month = '30d';
    case Quarter = '90d';

    public function seconds(): int
    {
        return match ($this) {
            self::Day => 86400,
            self::Week => 7 * 86400,
            self::Month => 30 * 86400,
            self::Quarter => 90 * 86400,
        };
    }

    /**
     * Seconds covered by one bar of the uptime strip.
     */
    public function bucketSeconds(): int
    {
        return match ($this) {
            self::Day => 3600,
            self::Week => 6 * 3600,
            self::Month, self::Quarter => 86400,
        };
    }

    /**
     * Seconds covered by one point of the response chart. Always divides
     * evenly into bucketSeconds(), so both come from one query.
     */
    public function pointSeconds(): int
    {
        return match ($this) {
            self::Day => 1800,
            self::Week => 2 * 3600,
            self::Month => 8 * 3600,
            self::Quarter => 86400,
        };
    }

    /**
     * The shortest range that still shows everything recorded since a time.
     */
    public static function covering(?int $since): self
    {
        $age = $since === null ? 0 : now()->timestamp - $since;

        foreach (self::cases() as $range) {
            if ($age <= $range->seconds()) {
                return $range;
            }
        }

        return self::Quarter;
    }
}
