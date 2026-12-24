<?php

namespace App\Services\Alerts\Channels;

use App\Enums\AlertType;
use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;

class PagerDutyChannel extends Channel
{
    public function accepts(AlertMessage $alert): bool
    {
        return $alert->type !== AlertType::Reminder;
    }

    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        $isOver = in_array($alert->type, [AlertType::Recovered, AlertType::Test], true);

        $this->http($integration)->post('https://events.pagerduty.com/v2/enqueue', [
            'routing_key' => $config['routing_key'],
            'event_action' => $isOver ? 'resolve' : 'trigger',
            'dedup_key' => $alert->dedupeKey(),
            'payload' => [
                'summary' => $alert->title,
                'source' => $alert->monitorUrl ?? $alert->workspace,
                'severity' => $alert->type->isUrgent() ? 'critical' : 'warning',
                'timestamp' => gmdate(DATE_ATOM, $alert->occurredAt),
                'custom_details' => ['message' => $alert->body, 'cause' => $alert->cause],
            ],
            'links' => [['href' => $alert->url, 'text' => 'View in Uptimer']],
        ]);
    }
}
