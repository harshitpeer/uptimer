<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Half an hour of checks for one monitor, added up.
 */
#[Fillable([
    'slot', 'checks', 'down', 'degraded', 'responses', 'response_ms', 'max_ms',
    'dns_ms', 'connect_ms', 'tls_ms', 'wait_ms', 'download_ms', 'histogram',
])]
class CheckRollup extends Model
{
    public const SLOT_SECONDS = 1800;

    /** Each histogram step is 5% wider than the last, so percentiles land within 5%. */
    private const HISTOGRAM_GROWTH = 1.05;

    public $timestamps = false;

    protected $attributes = [
        'checks' => 0, 'down' => 0, 'degraded' => 0, 'responses' => 0, 'response_ms' => 0, 'max_ms' => 0,
        'dns_ms' => 0, 'connect_ms' => 0, 'tls_ms' => 0, 'wait_ms' => 0, 'download_ms' => 0,
        'histogram' => '{}',
    ];

    /**
     * @return BelongsTo<Monitor, $this>
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    public static function slotFor(int $timestamp): int
    {
        return $timestamp - ($timestamp % self::SLOT_SECONDS);
    }

    public static function histogramStep(int $ms): int
    {
        return (int) round(log(max(1, $ms)) / log(self::HISTOGRAM_GROWTH));
    }

    /**
     * @param  array<int, int>  $histogram
     */
    public static function percentile(array $histogram, int $percentile): ?int
    {
        $total = array_sum($histogram);

        if ($total === 0) {
            return null;
        }

        ksort($histogram);
        $target = (int) ceil($total * $percentile / 100);
        $seen = 0;

        foreach ($histogram as $step => $count) {
            $seen += $count;

            if ($seen >= $target) {
                return (int) round(self::HISTOGRAM_GROWTH ** $step);
            }
        }

        return null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot' => 'integer',
            'checks' => 'integer',
            'down' => 'integer',
            'degraded' => 'integer',
            'responses' => 'integer',
            'response_ms' => 'integer',
            'max_ms' => 'integer',
            'dns_ms' => 'integer',
            'connect_ms' => 'integer',
            'tls_ms' => 'integer',
            'wait_ms' => 'integer',
            'download_ms' => 'integer',
            'histogram' => 'array',
        ];
    }
}
