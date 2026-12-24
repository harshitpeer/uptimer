<?php

namespace App\Services\Alerts\Channels;

use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;

class DiscordChannel extends Channel
{
    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        $role = $config['role_id'] ?? null;
        $mentionsRole = $role && $alert->type->isUrgent();

        $this->http($integration)->post($config['webhook_url'], [
            'username' => 'Uptimer',
            'content' => $mentionsRole ? "<@&{$role}>" : '',
            'allowed_mentions' => ['roles' => $mentionsRole ? [$role] : [], 'parse' => []],
            'embeds' => [[
                'title' => $alert->title,
                'description' => $alert->body,
                'url' => $alert->url,
                'color' => hexdec(ltrim($alert->type->color(), '#')),
                'timestamp' => gmdate(DATE_ATOM, $alert->occurredAt),
            ]],
        ]);
    }
}
