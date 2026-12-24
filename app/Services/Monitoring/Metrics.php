<?php

namespace App\Services\Monitoring;

use App\Enums\Range;
use App\Models\CheckRollup;
use App\Models\Monitor;
use Illuminate\Support\Collection;
use stdClass;

/**
 * Reads history back as chart-ready numbers.
 *
 * Bars and points are sent as compact rows of [uptime, average ms, status],
 * oldest first. Times are Unix timestamps.
 */
class Metrics
{
    /**
     * @param  Collection<int, Monitor>  $monitors
     * @return array{range: string, start: int, end: int, monitors: array<string, array<string, mixed>>}
     */
    public function forMonitors(Collection $monitors, Range $range): array
    {
        $end = CheckRollup::slotFor(now()->timestamp) + CheckRollup::SLOT_SECONDS;
        $start = $end - $range->seconds();
        $ids = $monitors->pluck('id')->all();

        $points = $this->points($ids, $start, $end, $range->pointSeconds());
        $previous = $this->totals($ids, $start - $range->seconds(), $start);

        return [
            'range' => $range->value,
            'start' => $start,
            'end' => $end,
            'monitors' => $monitors->mapWithKeys(fn (Monitor $monitor): array => [
                $monitor->public_id => $this->describe($points->get($monitor->id, collect()), $previous->get($monitor->id), $range),
            ])->all(),
        ];
    }

    /**
     * Percentiles, peak and request phases for one monitor.
     *
     * @return array{p50: int|null, p95: int|null, p99: int|null, peak: int|null, timings: array<string, int>|null}
     */
    public function responseProfile(Monitor $monitor, Range $range): array
    {
        $end = CheckRollup::slotFor(now()->timestamp) + CheckRollup::SLOT_SECONDS;
        $rollups = $monitor->rollups()->where('slot', '>=', $end - $range->seconds());
        $histogram = [];

        foreach ((clone $rollups)->toBase()->pluck('histogram') as $slot) {
            foreach (json_decode($slot, true) as $step => $count) {
                $histogram[$step] = ($histogram[$step] ?? 0) + $count;
            }
        }

        $sums = $rollups->toBase()->selectRaw(
            'sum(responses) as responses, max(max_ms) as peak, sum(dns_ms) as dns, sum(connect_ms) as connect_time, '.
            'sum(tls_ms) as tls, sum(wait_ms) as wait_time, sum(download_ms) as download'
        )->first();

        $responses = (int) $sums->responses;

        return [
            'p50' => CheckRollup::percentile($histogram, 50),
            'p95' => CheckRollup::percentile($histogram, 95),
            'p99' => CheckRollup::percentile($histogram, 99),
            'peak' => $responses ? (int) $sums->peak : null,
            'timings' => $responses ? array_map(fn ($sum): int => (int) round($sum / $responses), [
                'DNS lookup' => $sums->dns,
                'Connect' => $sums->connect_time,
                'TLS setup' => $sums->tls,
                'Server wait' => $sums->wait_time,
                'Download' => $sums->download,
            ]) : null,
        ];
    }

    /**
     * @param  Collection<int, stdClass>  $points  keyed by point index
     * @return array<string, mixed>
     */
    private function describe(Collection $points, ?stdClass $previous, Range $range): array
    {
        $perBucket = intdiv($range->bucketSeconds(), $range->pointSeconds());
        $pointCount = intdiv($range->seconds(), $range->pointSeconds());

        $rows = [];
        for ($i = 0; $i < $pointCount; $i++) {
            $rows[] = $points->get($i);
        }

        return [
            ...$this->summary($rows),
            'previous' => $this->summary([$previous]),
            'points' => array_map(fn (?stdClass $row): array => $this->row([$row]), $rows),
            'buckets' => array_map($this->row(...), array_chunk($rows, $perBucket)),
        ];
    }

    /**
     * @param  array<int, stdClass|null>  $rows
     * @return array{uptime: float|null, avgMs: int|null}
     */
    private function summary(array $rows): array
    {
        [$uptime, $avgMs] = $this->row($rows);

        return ['uptime' => $uptime, 'avgMs' => $avgMs];
    }

    /**
     * @param  array<int, stdClass|null>  $rows
     * @return array{0: float|null, 1: int|null, 2: string}
     */
    private function row(array $rows): array
    {
        $rows = array_filter($rows);
        $checks = array_sum(array_column($rows, 'checks'));

        if ($checks === 0) {
            return [null, null, 'none'];
        }

        $down = array_sum(array_column($rows, 'down'));
        $responses = array_sum(array_column($rows, 'responses'));

        return [
            round(100 * (1 - $down / $checks), 4),
            $responses ? (int) round(array_sum(array_column($rows, 'response_ms')) / $responses) : null,
            match (true) {
                $down > 0 => 'down',
                array_sum(array_column($rows, 'degraded')) > 0 => 'degraded',
                default => 'up',
            },
        ];
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Collection<int, stdClass>>
     */
    private function points(array $ids, int $start, int $end, int $size): Collection
    {
        // Whole-number maths written so SQLite, MySQL and PostgreSQL agree on it.
        $offset = "(slot - {$start}) - ((slot - {$start}) % {$size})";

        return CheckRollup::query()->toBase()
            ->whereIntegerInRaw('monitor_id', $ids)
            ->where('slot', '>=', $start)
            ->where('slot', '<', $end)
            ->selectRaw("monitor_id, {$offset} as point_offset, ".self::SUMS)
            ->groupByRaw("monitor_id, {$offset}")
            ->get()
            ->map($this->toIntegers(...))
            ->groupBy('monitor_id')
            ->map(fn (Collection $rows): Collection => $rows->keyBy(fn (stdClass $row): int => intdiv($row->point_offset, $size)));
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, stdClass>
     */
    private function totals(array $ids, int $start, int $end): Collection
    {
        return CheckRollup::query()->toBase()
            ->whereIntegerInRaw('monitor_id', $ids)
            ->where('slot', '>=', $start)
            ->where('slot', '<', $end)
            ->selectRaw('monitor_id, '.self::SUMS)
            ->groupBy('monitor_id')
            ->get()
            ->map($this->toIntegers(...))
            ->keyBy('monitor_id');
    }

    private const SUMS = 'sum(checks) as checks, sum(down) as down, sum(degraded) as degraded, sum(responses) as responses, sum(response_ms) as response_ms';

    /**
     * MySQL and PostgreSQL return sums as strings.
     */
    private function toIntegers(stdClass $row): stdClass
    {
        return (object) array_map(intval(...), (array) $row);
    }
}
