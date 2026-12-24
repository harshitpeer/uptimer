<?php

namespace App\Services\Alerts\Channels;

use App\Mail\AlertMail;
use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\Channel;
use Illuminate\Support\Facades\Mail;

class EmailChannel extends Channel
{
    public function send(array $config, AlertMessage $alert, Integration $integration): void
    {
        $recipients = preg_split('/[\s,;]+/', $config['recipients'], flags: PREG_SPLIT_NO_EMPTY);

        Mail::to($recipients)->send(new AlertMail($alert));
    }
}
