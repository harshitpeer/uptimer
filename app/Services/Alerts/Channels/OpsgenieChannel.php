<?php

namespace App\Services\Alerts\Channels;

use App\Enums\AlertType;
use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;

class OpsgenieChannel extends Channel
{
    public function accepts(AlertMessage $alert): bool
    {
        return $alert->type !== AlertType::Reminder;
    }

    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        $host = ($config['region'] ?? 'us') === 'eu' ? 'api.eu.opsgenie.com' : 'api.opsgenie.com';
        $http = $this->http($integration)->withHeaders(['Authorization' => 'GenieKey '.$config['api_key']]);

        if ($alert->type === AlertType::Recovered) {
            $http->post("https://{$host}/v2/alerts/{$alert->dedupeKey()}/close?identifierType=alias", ['source' => 'Uptimer']);

            return;
        }

        $http->post("https://{$host}/v2/alerts", [
            'message' => mb_substr($alert->title, 0, 130),
            'alias' => $alert->dedupeKey(),
            'description' => $alert->body."\n".$alert->url,
            'priority' => match (true) {
                $alert->type === AlertType::Test => 'P5',
                $alert->type->isUrgent() => 'P1',
                default => 'P3',
            },
            'source' => 'Uptimer',
        ]);
    }
}
