<?php

namespace App\Services\Alerts\Channels;

use App\Enums\AlertType;
use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;

class DatadogChannel extends Channel
{
    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        $this->http($integration)
            ->withHeaders(['DD-API-KEY' => $config['api_key']])
            ->post("https://api.{$config['site']}/api/v1/events", [
                'title' => $alert->title,
                'text' => $alert->body."\n".$alert->url,
                'aggregation_key' => $alert->dedupeKey(),
                'alert_type' => match (true) {
                    $alert->type === AlertType::Recovered => 'success',
                    $alert->type === AlertType::Test => 'info',
                    $alert->type->isUrgent() => 'error',
                    default => 'warning',
                },
                'tags' => ['source:uptimer', 'monitor:'.($alert->monitorName ?? 'test')],
            ]);
    }

    /**
     * @param  array<string, string|null>  $config
     * @param  list<array{monitor: string, host: string, up: bool, ms: int|null}>  $results
     */
    public function sendMetrics(array $config, int $timestamp, array $results, Integration $integration): void
    {
        $series = [];

        foreach ($results as $result) {
            $tags = ['monitor:'.$result['monitor'], 'host_checked:'.$result['host']];
            $series[] = ['metric' => 'uptimer.up', 'type' => 3, 'points' => [['timestamp' => $timestamp, 'value' => (int) $result['up']]], 'tags' => $tags];

            if ($result['ms'] !== null) {
                $series[] = ['metric' => 'uptimer.response_time', 'type' => 3, 'unit' => 'millisecond', 'points' => [['timestamp' => $timestamp, 'value' => $result['ms']]], 'tags' => $tags];
            }
        }

        $this->http($integration)
            ->withHeaders(['DD-API-KEY' => $config['api_key']])
            ->post("https://api.{$config['site']}/api/v2/series", ['series' => $series]);
    }
}
