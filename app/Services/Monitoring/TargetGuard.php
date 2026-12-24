<?php

namespace App\Services\Monitoring;

use App\Enums\Role;
use App\Models\Workspace;
use App\Services\InstanceSettings;
use Closure;
use GuzzleHttp\Promise\Create;
use Illuminate\Http\Client\PendingRequest;
use Psr\Http\Message\RequestInterface;

/**
 * Stops people who merely signed up on a shared install from using it to
 * reach the network it runs in. Admins may monitor anything.
 */
class TargetGuard
{
    public function __construct(private InstanceSettings $settings) {}

    public function isRestricted(Workspace $workspace): bool
    {
        return ! $this->settings->allowPrivateTargets()
            && ! $workspace->users->contains('role', Role::Admin);
    }

    /**
     * Guard every request this client makes for the workspace, redirects included.
     */
    public function protect(PendingRequest $request, Workspace $workspace): PendingRequest
    {
        return $this->isRestricted($workspace)
            ? $request->withMiddleware($this->middleware())
            : $request;
    }

    /**
     * Addresses that are safe to connect to for this host.
     *
     * @return non-empty-list<string>
     *
     * @throws BlockedTargetException
     */
    public function publicAddresses(string $host): array
    {
        $addresses = $this->resolve(trim($host, '[]'));

        if ($addresses === []) {
            throw new BlockedTargetException('DNS lookup failed');
        }

        foreach ($addresses as $address) {
            if (! $this->isPublic($address)) {
                throw new BlockedTargetException('Private network addresses are not allowed on this server');
            }
        }

        return $addresses;
    }

    public function isPublic(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
            return false;
        }

        // NAT64 and 6to4 addresses carry an IPv4 address inside them.
        return preg_match('/^(64:ff9b:|2002:)/i', $address) !== 1;
    }

    /**
     * @return list<string>
     */
    protected function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $addresses = gethostbynamel($host) ?: [];

        if ($addresses === []) {
            $addresses = array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');
        }

        return array_values($addresses);
    }

    /**
     * Runs beneath Guzzle's redirect handling, so it sees every hop. The
     * address that was checked is pinned, so a second DNS answer can't swap it.
     */
    private function middleware(): Closure
    {
        return fn (callable $handler): Closure => function (RequestInterface $request, array $options) use ($handler) {
            $uri = $request->getUri();
            $host = $uri->getHost();

            try {
                $addresses = $this->publicAddresses($host);
            } catch (BlockedTargetException $exception) {
                return Create::rejectionFor($exception);
            }

            $port = $uri->getPort() ?? ($uri->getScheme() === 'https' ? 443 : 80);
            $options['curl'][CURLOPT_RESOLVE] = [$host.':'.$port.':'.implode(',', $addresses)];
            $options['proxy'] = '';

            return $handler($request, $options);
        };
    }
}
