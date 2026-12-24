<?php

namespace App\Jobs;

use App\Mail\IncidentUpdateMail;
use App\Models\IncidentUpdate;
use App\Models\Subscriber;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class NotifySubscribers implements ShouldQueueAfterCommit
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public IncidentUpdate $update) {}

    /**
     * Queue one email per subscriber, so one bad address can't hold up the rest.
     */
    public function handle(): void
    {
        $this->update->incident->monitor->workspace->subscribers()
            ->whereNotNull('confirmed_at')
            ->lazyById()
            ->each(fn (Subscriber $subscriber) => Mail::to($subscriber->email)
                ->queue(new IncidentUpdateMail($this->update, $subscriber)));
    }
}
