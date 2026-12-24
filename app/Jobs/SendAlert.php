<?php

namespace App\Jobs;

use App\Models\Integration;
use App\Services\Alerts\AlertMessage;
use App\Services\Alerts\IntegrationCatalog;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\RequestException;
use Symfony\Component\Mailer\Exception\ExceptionInterface;
use Throwable;

class SendAlert implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 5;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public Integration $integration,
        public AlertMessage $alert,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 120, 600];
    }

    public function handle(): void
    {
        IntegrationCatalog::channel($this->integration->type)
            ->send($this->integration->config, $this->alert, $this->integration);

        $this->integration->update(['last_sent_at' => now(), 'failed_at' => null, 'last_error' => null]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->integration->update(['failed_at' => now(), 'last_error' => self::describe($exception)]);
    }

    /**
     * Exception messages can contain webhook URLs and tokens, so never show them as they are.
     */
    public static function describe(?Throwable $exception): string
    {
        return match (true) {
            $exception instanceof RequestException => "The service answered with HTTP {$exception->response->status()}.",
            $exception instanceof ExceptionInterface => 'The mail server rejected the message. Check the mail settings in .env.',
            default => 'The service could not be reached.',
        };
    }
}
