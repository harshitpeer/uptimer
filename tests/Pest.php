<?php

use App\Models\Monitor;
use App\Services\Monitoring\CheckRecorder;
use App\Services\Monitoring\CheckResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => Http::preventStrayRequests())
    ->in('Feature');

/**
 * Feed a monitor the same result several times, one interval apart.
 */
function recordChecks(Monitor $monitor, CheckResult $result, int $times = 1): void
{
    for ($i = 0; $i < $times; $i++) {
        test()->travel(60)->seconds();
        app(CheckRecorder::class)->record($monitor, $result);
    }
}
