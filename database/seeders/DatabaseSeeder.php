<?php

namespace Database\Seeders;

use App\Enums\Impact;
use App\Enums\MonitorStatus;
use App\Enums\Role;
use App\Enums\UpdateStatus;
use App\Models\CheckRollup;
use App\Models\Monitor;
use App\Models\User;
use App\Services\AccountCreator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Fills a development install with the sample workspace from the design:
 * eight monitors and 90 days of history. Never needed in production.
 */
class DatabaseSeeder extends Seeder
{
    private const EMAIL = 'alex@acme.test';

    /** @var list<array{0: string, 1: string, 2: string, 3: int, 4: string, 5: int, 6: string}> */
    private const MONITORS = [
        ['Checkout API', 'https://api.acme.test/checkout/health', 'Core API', 186, 'amber', 23, 'DigiCert'],
        ['Docs search', 'https://docs.acme.test/api/search', 'Web & apps', 92, 'blue', 51, 'Let’s Encrypt'],
        ['Acme API', 'https://api.acme.test/health', 'Core API', 118, 'violet', 64, 'DigiCert'],
        ['Marketing site', 'https://acme.test', 'Web & apps', 74, 'rose', 11, 'Cloudflare'],
        ['Customer dashboard', 'https://app.acme.test', 'Web & apps', 142, 'blue', 142, 'DigiCert'],
        ['Auth service', 'https://auth.acme.test/health', 'Core API', 66, 'teal', 88, 'Let’s Encrypt'],
        ['Webhooks', 'https://hooks.acme.test/ping', 'Core API', 158, 'orange', 73, 'Sectigo'],
        ['CDN & assets', 'https://cdn.acme.test/health', 'Infrastructure', 38, 'green', 127, 'Cloudflare'],
    ];

    /**
     * Monitor, title, impact, cause, minutes ago it started, minutes it lasted (null = still going).
     *
     * @var list<array{0: string, 1: string, 2: Impact, 3: string, 4: int, 5: int|null}>
     */
    private const INCIDENTS = [
        ['Checkout API', 'Checkout API is responding slowly', Impact::Degraded, 'Slow responses', 14, null],
        ['Docs search', 'Docs search is unavailable', Impact::Down, 'DNS lookup failed', 4, null],
        ['Acme API', 'Acme API is unavailable', Impact::Down, 'HTTP 502 response', 8640, 4],
        ['Customer dashboard', 'Customer dashboard is responding slowly', Impact::Degraded, 'Slow responses', 17280, 7],
        ['Marketing site', 'Marketing site is responding slowly', Impact::Degraded, 'Slow responses', 33120, 11],
        ['Auth service', 'Auth service is unavailable', Impact::Down, 'Timed out', 59040, 2],
        ['CDN & assets', 'CDN & assets is unavailable', Impact::Down, 'HTTP 503 response', 83520, 44],
    ];

    /**
     * Seed the application's database.
     */
    public function run(AccountCreator $accounts): void
    {
        if (User::where('email', self::EMAIL)->exists()) {
            $this->command->warn('The sample workspace is already here.');

            return;
        }

        $password = Str::password(14, symbols: false);
        $user = $accounts->create('Alex Morgan', self::EMAIL, $password, Role::Admin, 'Acme Inc.');
        $user->workspace->update(['status_page_enabled' => true]);

        mt_srand(7);

        foreach (self::MONITORS as [$name, $url, $group, $baseMs, $hue, $sslDays, $issuer]) {
            $monitor = $user->workspace->monitors()->make(['name' => $name, 'url' => $url, 'group_name' => $group, 'channels' => ['email']]);
            $monitor->forceFill([
                'hue' => $hue, 'status' => MonitorStatus::Up, 'last_response_ms' => $baseMs, 'last_checked_at' => time(),
                'ssl_expires_at' => now()->addDays($sslDays)->addHour(), 'ssl_issuer' => $issuer,
                // These addresses don't exist, so hold checks off for a year.
                'next_check_at' => now()->addYear()->timestamp,
            ])->save();

            $this->seedIncidents($monitor);
            $this->seedHistory($monitor, $baseMs);
        }

        $this->command->info('Sample workspace ready. Log in as '.self::EMAIL." with the password {$password}");
    }

    private function seedIncidents(Monitor $monitor): void
    {
        foreach (self::INCIDENTS as [$name, $title, $impact, $cause, $startedAgo, $lasted]) {
            if ($name !== $monitor->name) {
                continue;
            }

            $start = now()->subMinutes($startedAgo);
            $end = $lasted === null ? null : $start->copy()->addMinutes($lasted);

            $incident = $monitor->incidents()->create([
                'title' => $title, 'impact' => $impact, 'cause' => $cause,
                'summary' => $impact === Impact::Down
                    ? 'Checks are failing and the service is not responding normally.'
                    : 'Checks are passing, but responses are slower than normal.',
                'started_at' => $start, 'alerted_at' => $start, 'recovered_at' => $end, 'resolved_at' => $end?->copy()->addMinutes(10),
            ]);

            $incident->updates()->create(['status' => UpdateStatus::Investigating, 'body' => "{$cause}. We are investigating.", 'created_at' => $start]);

            if ($end !== null) {
                $incident->updates()->create(['status' => UpdateStatus::Monitoring, 'body' => 'Checks are passing again. We are watching to make sure it stays that way.', 'created_at' => $end]);
                $incident->updates()->create(['status' => UpdateStatus::Resolved, 'body' => 'Checks have passed for 10 minutes. This incident is resolved.', 'created_at' => $end->copy()->addMinutes(10)]);
            } else {
                $monitor->forceFill([
                    'status' => $impact === Impact::Down ? MonitorStatus::Down : MonitorStatus::Degraded,
                    'last_response_ms' => $impact === Impact::Down ? null : 1840,
                ])->save();
            }
        }
    }

    private function seedHistory(Monitor $monitor, int $baseMs): void
    {
        $now = time();
        $incidents = $monitor->incidents()->get();
        $rows = [];

        for ($slot = CheckRollup::slotFor($now - 178 * 86400); $slot <= $now; $slot += CheckRollup::SLOT_SECONDS) {
            $checks = $slot + CheckRollup::SLOT_SECONDS > $now ? max(1, intdiv($now - $slot, 60)) : 30;
            $down = $degraded = 0;

            foreach ($incidents as $incident) {
                $from = max($slot, $incident->started_at->timestamp);
                $to = min($slot + CheckRollup::SLOT_SECONDS, $incident->recovered_at?->timestamp ?? $now);
                $minutes = min($checks, max(0, intdiv($to - $from + 59, 60)));
                $incident->impact === Impact::Down ? $down = $minutes : $degraded = $minutes;
            }

            $wave = 1 + 0.13 * sin(((gmdate('G', $slot) - 9) / 24) * 2 * M_PI);
            $average = (int) round($baseMs * $wave * (0.9 + mt_rand(0, 200) / 1000) * (1 + 1.6 * $degraded / $checks));
            $responses = $checks - $down;
            $total = $average * $responses;

            $rows[] = [
                'monitor_id' => $monitor->id, 'slot' => $slot, 'checks' => $checks, 'down' => $down, 'degraded' => $degraded,
                'responses' => $responses, 'response_ms' => $total, 'max_ms' => $responses ? (int) ($average * 1.6) : 0,
                'dns_ms' => (int) ($total * 0.08), 'connect_ms' => (int) ($total * 0.13), 'tls_ms' => (int) ($total * 0.19),
                'wait_ms' => (int) ($total * 0.53), 'download_ms' => (int) ($total * 0.07),
                'histogram' => json_encode($responses ? [
                    CheckRollup::histogramStep($average) => max(1, (int) ($responses * 0.8)),
                    CheckRollup::histogramStep((int) ($average * 1.35)) => max(1, (int) ($responses * 0.2)),
                ] : []),
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            CheckRollup::insert($chunk);
        }

        for ($i = 0; $i < 8; $i++) {
            $isDown = $monitor->status === MonitorStatus::Down && $i < 4;
            $monitor->checks()->create([
                'checked_at' => $now - $i * 60,
                'status' => $isDown ? MonitorStatus::Down : MonitorStatus::Up,
                'http_status' => $isDown ? null : 200,
                'response_ms' => $isDown ? null : (int) ($baseMs * (0.9 + mt_rand(0, 200) / 1000)),
                'error' => $isDown ? 'DNS lookup failed' : null,
            ]);
        }
    }
}
