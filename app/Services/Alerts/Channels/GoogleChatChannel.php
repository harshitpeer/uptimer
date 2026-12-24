<?php

namespace App\Services\Alerts\Channels;

use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;

class GoogleChatChannel extends Channel
{
    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        $this->http($integration)->post($config['webhook_url'], [
            'cardsV2' => [[
                'cardId' => $alert->dedupeKey(),
                'card' => [
                    'header' => ['title' => $alert->title, 'subtitle' => $alert->workspace],
                    'sections' => [['widgets' => [
                        ['textParagraph' => ['text' => e($alert->body)]],
                        ['buttonList' => ['buttons' => [['text' => 'View in Uptimer', 'onClick' => ['openLink' => ['url' => $alert->url]]]]]],
                    ]]],
                ],
            ]],
        ]);
    }
}
