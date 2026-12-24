<?php

namespace App\Services\Alerts;

use App\Models\Integration;
use App\Services\Monitoring\TargetGuard;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;

abstract class Channel
{
    public function __construct(protected TargetGuard $guard) {}

    /**
     * Deliver the alert, or throw so that it is tried again.
     *
     * @param  array<string, string|null>  $config
     */
    abstract public function send(array $config, AlertMessage $alert, Integration $integration): void;

    public function accepts(AlertMessage $alert): bool
    {
        return true;
    }

    protected function http(Integration $integration): PendingRequest
    {
        return $this->guard->protect(Http::connectTimeout(5)->timeout(10)->acceptJson(), $integration->workspace)
            ->withOptions(['allow_redirects' => false])
            ->withResponseMiddleware(function (ResponseInterface $response): ResponseInterface {
                if (intdiv($response->getStatusCode(), 100) === 3) {
                    throw new RuntimeException('The endpoint redirected instead of accepting the alert.');
                }

                return $response;
            })
            ->throw();
    }
}
