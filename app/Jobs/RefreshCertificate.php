<?php

namespace App\Jobs;

use App\Models\Monitor;
use App\Services\Alerts\AlertDispatcher;
use App\Services\Monitoring\CertificateInspector;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

class RefreshCertificate implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 1;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Monitor $monitor) {}

    public function handle(CertificateInspector $inspector, AlertDispatcher $alerts): void
    {
        $certificate = $inspector->inspect($this->monitor);

        if ($certificate === null) {
            return;
        }

        if ($this->monitor->ssl_expires_at?->equalTo($certificate['expires_at']) !== true) {
            $this->monitor->ssl_warned_days = null;
        }

        $this->monitor->ssl_expires_at = $certificate['expires_at'];
        $this->monitor->ssl_issuer = $certificate['issuer'];

        $daysLeft = $this->monitor->sslDaysLeft();
        $warning = collect(config('uptimer.rules.ssl_warning_days'))->sort()->first(fn (int $days): bool => $daysLeft <= $days);
        $isNews = $warning !== null && ($this->monitor->ssl_warned_days === null || $warning < $this->monitor->ssl_warned_days);

        if ($isNews) {
            $this->monitor->ssl_warned_days = $warning;
        }

        $this->monitor->save();

        if ($isNews) {
            $alerts->certificateExpiring($this->monitor, $daysLeft);
        }
    }
}
