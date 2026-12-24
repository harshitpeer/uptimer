<?php

namespace App\Services\Alerts\Channels;

use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;

class SlackChannel extends Channel
{
    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        $this->http($integration)->post($config['webhook_url'], [
            'text' => $this->escape($alert->title),
            'attachments' => [[
                'color' => $alert->type->color(),
                'blocks' => [
                    ['type' => 'section', 'text' => ['type' => 'mrkdwn', 'text' => '*'.$this->escape($alert->title)."*\n".$this->escape($alert->body)]],
                    ['type' => 'actions', 'elements' => [[
                        'type' => 'button',
                        'text' => ['type' => 'plain_text', 'text' => $alert->type->isUrgent() ? 'View and acknowledge' : 'View details'],
                        'url' => $alert->url,
                    ]]],
                ],
            ]],
        ]);
    }

    private function escape(string $text): string
    {
        return strtr($text, ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;']);
    }
}
