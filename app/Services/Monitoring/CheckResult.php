<?php

namespace App\Services\Monitoring;

/**
 * What one request told us. Timings are the phases of that request, in ms.
 */
final readonly class CheckResult
{
    /**
     * @param  array{dns: int, connect: int, tls: int, wait: int, download: int}|null  $timings
     */
    public function __construct(
        public bool $passed,
        public ?int $responseMs = null,
        public ?int $httpStatus = null,
        public ?string $error = null,
        public ?array $timings = null,
    ) {}

    /**
     * @param  array{dns: int, connect: int, tls: int, wait: int, download: int}|null  $timings
     */
    public static function passed(int $responseMs, int $httpStatus = 200, ?array $timings = null): self
    {
        return new self(true, $responseMs, $httpStatus, timings: $timings);
    }

    public static function failed(string $error, ?int $httpStatus = null, ?int $responseMs = null): self
    {
        return new self(false, $responseMs, $httpStatus, $error);
    }
}
