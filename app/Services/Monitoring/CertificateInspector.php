<?php

namespace App\Services\Monitoring;

use App\Models\Monitor;
use Illuminate\Support\Carbon;

class CertificateInspector
{
    public function __construct(private TargetGuard $guard) {}

    /**
     * Read the certificate a host presents, even if it is expired or untrusted.
     *
     * @return array{expires_at: Carbon, issuer: string}|null
     */
    public function inspect(Monitor $monitor): ?array
    {
        $host = trim((string) parse_url($monitor->url, PHP_URL_HOST), '[]');
        $port = parse_url($monitor->url, PHP_URL_PORT) ?: 443;
        $address = $host;

        if ($this->guard->isRestricted($monitor->workspace)) {
            try {
                $address = $this->guard->publicAddresses($host)[0];
            } catch (BlockedTargetException) {
                return null;
            }
        }

        $address = str_contains($address, ':') ? "[{$address}]" : $address;

        $socket = @stream_socket_client(
            "ssl://{$address}:{$port}",
            timeout: config('uptimer.checks.connect_timeout'),
            context: stream_context_create(['ssl' => [
                'capture_peer_cert' => true,
                'peer_name' => $host,
                'SNI_enabled' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
            ]]),
        );

        if ($socket === false) {
            return null;
        }

        $certificate = openssl_x509_parse(stream_context_get_params($socket)['options']['ssl']['peer_certificate']);
        fclose($socket);

        if ($certificate === false) {
            return null;
        }

        $issuer = $certificate['issuer']['O'] ?? $certificate['issuer']['CN'] ?? 'Unknown issuer';

        return [
            'expires_at' => Carbon::createFromTimestamp($certificate['validTo_time_t']),
            'issuer' => mb_substr(is_array($issuer) ? $issuer[0] : $issuer, 0, 255),
        ];
    }
}
