<?php

namespace App\Services\Alerts\Channels;

use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;

class TelegramChannel extends Channel
{
    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        $this->http($integration)->post("https://api.telegram.org/bot{$config['bot_token']}/sendMessage", array_filter([
            'chat_id' => $config['chat_id'],
            'message_thread_id' => $config['topic_id'] ?? null,
            'parse_mode' => 'HTML',
            'text' => '<b>'.e($alert->title)."</b>\n".e($alert->body)."\n".e($alert->url),
        ]));
    }
}
