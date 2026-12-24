<?php

namespace App\Services\Alerts\Channels;

use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;

class SmsChannel extends Channel
{
    public function accepts(AlertMessage $alert): bool
    {
        return $alert->type->isUrgent();
    }

    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        foreach (preg_split('/[\s,;]+/', $config['to'], flags: PREG_SPLIT_NO_EMPTY) as $number) {
            $this->http($integration)
                ->asForm()
                ->withBasicAuth($config['account_sid'], $config['auth_token'])
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$config['account_sid']}/Messages.json", [
                    'From' => $config['from'],
                    'To' => $number,
                    'Body' => mb_substr("Uptimer: {$alert->title}. {$alert->cause} {$alert->url}", 0, 320),
                ]);
        }
    }
}
