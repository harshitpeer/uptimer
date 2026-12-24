<?php

namespace App\Services\Alerts\Channels;

use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;

class WebhookChannel extends Channel
{
    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        $body = json_encode($alert->toPayload(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $secret = $config['secret'] ?? null;

        $this->http($integration)
            ->withHeaders($secret ? ['X-Uptimer-Signature' => 'sha256='.hash_hmac('sha256', $body, $secret)] : [])
            ->withBody($body, 'application/json')
            ->post($config['webhook_url']);
    }
}
