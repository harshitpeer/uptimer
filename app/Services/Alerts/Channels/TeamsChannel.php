<?php

namespace App\Services\Alerts\Channels;

use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;

class TeamsChannel extends Channel
{
    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        $this->http($integration)->post($config['webhook_url'], [
            'type' => 'message',
            'attachments' => [[
                'contentType' => 'application/vnd.microsoft.card.adaptive',
                'content' => [
                    '$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json',
                    'type' => 'AdaptiveCard',
                    'version' => '1.4',
                    'body' => [
                        ['type' => 'TextBlock', 'size' => 'Medium', 'weight' => 'Bolder', 'wrap' => true, 'text' => $alert->title],
                        ['type' => 'TextBlock', 'wrap' => true, 'text' => $alert->body],
                    ],
                    'actions' => [['type' => 'Action.OpenUrl', 'title' => 'View in Uptimer', 'url' => $alert->url]],
                ],
            ]],
        ]);
    }
}
