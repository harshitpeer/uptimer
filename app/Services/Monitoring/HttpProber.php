<?php

namespace App\Services\Monitoring;

use App\Models\Monitor;
use GuzzleHttp\Exception\TooManyRedirectsException;
use GuzzleHttp\Psr7\FnStream;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\StreamInterface;
use Throwable;

class HttpProber
{
    public function __construct(private TargetGuard $guard) {}

    /**
     * Request every monitor's URL at the same time.
     *
     * @param  Collection<int, Monitor>  $monitors
     * @return array<int, CheckResult> keyed by monitor id
     */
    public function probe(Collection $monitors): array
    {
        $responses = Http::pool(
            fn (Pool $pool): array => $monitors
                ->map(fn (Monitor $monitor) => $this->prepare($pool->as((string) $monitor->id), $monitor)->get($monitor->url))
                ->all(),
            max(1, config('uptimer.checks.concurrency')),
        );

        return $monitors
            ->mapWithKeys(fn (Monitor $monitor): array => [
                $monitor->id => $this->interpret($responses[$monitor->id] ?? null),
            ])
            ->all();
    }

    private function prepare(PendingRequest $request, Monitor $monitor): PendingRequest
    {
        return $this->guard->protect($request, $monitor->workspace)
            ->connectTimeout(config('uptimer.checks.connect_timeout'))
            ->timeout(config('uptimer.checks.timeout'))
            ->withUserAgent('Uptimer/'.config('uptimer.version').' (+'.config('uptimer.repository').')')
            ->withHeaders(['Accept' => '*/*', 'Cache-Control' => 'no-cache'])
            ->withOptions(['sink' => $this->discardBody()]);
    }

    private function interpret(mixed $response): CheckResult
    {
        if ($response instanceof Throwable) {
            return CheckResult::failed($this->explain($response));
        }

        if (! $response instanceof Response) {
            return CheckResult::failed('No response');
        }

        $stats = $response->handlerStats();
        $total = max(1, $this->ms($stats['total_time'] ?? 0));

        return $response->status() < 400
            ? CheckResult::passed($total, $response->status(), $this->timings($stats, $total))
            : CheckResult::failed("HTTP {$response->status()} response", $response->status(), $total);
    }

    /**
     * cURL reports each phase as time since the start, so subtract the one before.
     *
     * @param  array<string, mixed>  $stats
     * @return array{dns: int, connect: int, tls: int, wait: int, download: int}
     */
    private function timings(array $stats, int $total): array
    {
        $dns = $this->ms($stats['namelookup_time'] ?? 0);
        $connected = max($dns, $this->ms($stats['connect_time'] ?? 0));
        $secured = max($connected, $this->ms($stats['appconnect_time'] ?? 0));
        $firstByte = max($secured, $this->ms($stats['starttransfer_time'] ?? 0));

        return [
            'dns' => $dns,
            'connect' => $connected - $dns,
            'tls' => $secured - $connected,
            'wait' => $firstByte - $secured,
            'download' => max(0, $total - $firstByte),
        ];
    }

    private function explain(Throwable $exception): string
    {
        for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
            if ($cause instanceof BlockedTargetException) {
                return $cause->getMessage();
            }

            if ($cause instanceof TooManyRedirectsException) {
                return 'Too many redirects';
            }
        }

        preg_match('/cURL error (\d+)/', $exception->getMessage(), $matches);

        return match ((int) ($matches[1] ?? 0)) {
            6 => 'DNS lookup failed',
            7 => 'Connection refused',
            28 => 'Timed out',
            35, 51, 58, 59, 60, 77, 83 => 'TLS certificate problem',
            52, 56 => 'Connection closed without a response',
            default => 'Request failed',
        };
    }

    private function ms(float|int $seconds): int
    {
        return (int) round($seconds * 1000);
    }

    /**
     * Only the status and timing matter, so throw the body away as it arrives.
     */
    private function discardBody(): StreamInterface
    {
        return new FnStream([
            'write' => fn (string $chunk): int => strlen($chunk),
            'isWritable' => fn (): bool => true,
            'isReadable' => fn (): bool => true,
            'isSeekable' => fn (): bool => false,
            'read' => fn (): string => '',
            'eof' => fn (): bool => true,
            'getContents' => fn (): string => '',
            '__toString' => fn (): string => '',
            'getSize' => fn (): int => 0,
            'getMetadata' => fn (): ?array => null,
            'close' => fn () => null,
            'detach' => fn () => null,
        ]);
    }
}
