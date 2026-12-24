<?php

namespace App\Jobs;

use App\Models\Integration;
use App\Services\Alerts\Channels\DatadogChannel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class StreamDatadogMetrics implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 30;

    public bool $deleteWhenMissingModels = true;

    /**
     * @param  list<array{monitor: string, host: string, up: bool, ms: int|null}>  $results
     */
    public function __construct(
        public Integration $integration,
        public int $timestamp,
        public array $results,
    ) {}

    public function handle(DatadogChannel $datadog): void
    {
        $datadog->sendMetrics($this->integration->config, $this->timestamp, $this->results, $this->integration);
    }

    public function failed(?Throwable $exception): void
    {
        $this->integration->update(['failed_at' => now(), 'last_error' => SendAlert::describe($exception)]);
    }
}
