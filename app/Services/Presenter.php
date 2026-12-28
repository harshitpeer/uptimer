<?php

namespace App\Services;

use App\Enums\Range;
use App\Models\Check;
use App\Models\CheckRollup;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\Integration;
use App\Models\Monitor;
use App\Models\User;
use App\Models\Workspace;
use App\Services\Alerts\IntegrationCatalog;
use App\Services\Monitoring\CheckRunner;
use App\Services\Monitoring\Metrics;
use Illuminate\Support\Collection;

/**
 * Shapes models into the data the browser-side scripts read.
 */
class Presenter
{
    public function __construct(private InstanceSettings $settings, private Metrics $metrics) {}

    /**
     * Everything the app frame needs, on every signed-in page.
     *
     * @return array<string, mixed>
     */
    public function shell(User $user): array
    {
        $workspace = $user->workspace;
        $monitors = $workspace->monitors()->orderBy('name')->get();
        $lastRun = CheckRunner::lastRunAt();

        return [
            'user' => [
                'name' => $user->name, 'email' => $user->email,
                'role' => ucfirst($user->role->value), 'isAdmin' => $user->isAdmin(),
            ],
            'workspace' => [
                'id' => $workspace->id, 'name' => $workspace->name, 'defaultInterval' => $workspace->default_interval,
                'thresholdMs' => $workspace->degraded_threshold_ms, 'statusPublished' => $workspace->status_page_enabled,
                'statusUrl' => $workspace->status_page_enabled ? $workspace->statusUrl() : route('status.show', $workspace->slug),
            ],
            'workspaces' => $user->workspaces()->orderBy('name')->get()
                ->map(fn (Workspace $workspace): array => ['id' => $workspace->id, 'name' => $workspace->name]),
            'limits' => [
                'workspaces' => $this->settings->workspaceLimit(),
                'monitors' => $this->settings->monitorLimit(),
                'minIntervalSec' => $this->settings->minInterval(),
                'historyDays' => $this->settings->historyDays(),
            ],
            'scheduler' => ['running' => $lastRun !== null && $lastRun > now()->timestamp - 600, 'lastRunAt' => $lastRun],
            'channels' => $workspace->integrations()->pluck('type')
                ->map(fn (string $type): array => ['id' => $type, 'label' => IntegrationCatalog::names()[$type] ?? $type])
                ->values(),
            'intervals' => collect($this->settings->intervals())->map(fn (string $label, int $value): array => compact('value', 'label'))->values(),
            'groups' => $monitors->pluck('group_name')->concat(config('uptimer.groups'))->unique()->values(),
            'monitors' => $monitors->map($this->monitor(...)),
            'incidents' => $this->incidents($workspace),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(User $user, ?Range $range): array
    {
        $monitors = $user->workspace->monitors;

        return [
            ...$this->shell($user),
            'metrics' => $this->metrics->forMonitors($monitors, $range ?? $this->defaultRange($monitors)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(User $user, Monitor $monitor, ?Range $range): array
    {
        $range ??= $this->defaultRange(collect([$monitor]));

        return [
            ...$this->shell($user),
            'monitorId' => $monitor->public_id,
            'metrics' => $this->metrics->forMonitors(collect([$monitor]), $range),
            'profile' => $this->metrics->responseProfile($monitor, $range),
            'checks' => $monitor->checks()->latest('checked_at')->latest('id')->limit(8)->get()
                ->map(fn (Check $check): array => [
                    'ts' => $check->checked_at * 1000, 'ms' => $check->response_ms, 'code' => $check->http_status,
                    'status' => $check->status->value, 'error' => $check->error,
                ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function monitor(Monitor $monitor): array
    {
        return [
            'id' => $monitor->public_id, 'name' => $monitor->name, 'url' => $monitor->url, 'host' => $monitor->host(),
            'group' => $monitor->group_name, 'hue' => $monitor->hue, 'tile' => mb_strtoupper(mb_substr($monitor->name, 0, 1)),
            'interval' => $monitor->interval, 'thresholdMs' => $monitor->threshold_ms, 'channels' => $monitor->channels,
            'isPublic' => $monitor->is_public, 'paused' => $monitor->is_paused, 'status' => $monitor->displayStatus(),
            'pausedUntil' => $monitor->paused_until?->getTimestampMs(),
            'currentMs' => $monitor->last_response_ms,
            'sslDays' => $monitor->usesTls() ? $monitor->sslDaysLeft() : null,
            'sslExpires' => $monitor->ssl_expires_at?->getTimestampMs(), 'sslIssuer' => $monitor->ssl_issuer,
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function incidents(Workspace $workspace, bool $publicOnly = false): Collection
    {
        return Incident::query()
            ->with(['updates' => fn ($updates) => $updates->oldest('id'), 'monitor', 'acknowledger'])
            ->whereHas('monitor', fn ($monitors) => $monitors
                ->where('workspace_id', $workspace->id)
                ->when($publicOnly, fn ($query) => $query->where('is_public', true)))
            ->where(fn ($query) => $query->whereNull('resolved_at')->orWhere('started_at', '>=', now()->subDays(90)))
            ->latest('started_at')
            ->limit(200)
            ->get()
            ->map(fn (Incident $incident): array => $this->incident($incident, $publicOnly));
    }

    /**
     * @return array<string, mixed>
     */
    private function incident(Incident $incident, bool $publicOnly): array
    {
        $end = $incident->recovered_at ?? $incident->resolved_at;

        return [
            'id' => $incident->public_id, 'title' => $incident->title, 'impact' => $incident->impact->value,
            'cause' => $incident->cause, 'summary' => $incident->summary,
            'startTs' => $incident->started_at->getTimestampMs(),
            'endTs' => $end?->getTimestampMs(),
            'ongoing' => $incident->resolved_at === null,
            'status' => $incident->resolved_at === null ? 'ongoing' : 'resolved',
            'recovered' => $incident->recovered_at !== null,
            'acknowledgedBy' => $publicOnly || $incident->acknowledged_at === null ? null : ($incident->acknowledger?->name ?? 'a former member'),
            'monitorId' => $incident->monitor->public_id, 'monitorName' => $incident->monitor->name,
            'monitorHost' => $incident->monitor->host(),
            'updates' => $incident->updates
                ->map(fn (IncidentUpdate $update): array => [
                    'status' => $update->status->value, 'text' => $update->body, 'ts' => $update->created_at->getTimestampMs(),
                ])->values(),
        ];
    }

    /**
     * Saved secrets never go back to the browser; it only learns that they are set.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function integrations(Workspace $workspace): Collection
    {
        $connected = $workspace->integrations()->get()->keyBy('type');

        return collect(IntegrationCatalog::all())->map(function (array $definition, string $type) use ($connected): array {
            /** @var Integration|null $integration */
            $integration = $connected->get($type);

            return [
                'id' => $type, 'name' => $definition['name'], 'tile' => $definition['tile'], 'bg' => $definition['bg'],
                'fg' => $definition['fg'], 'cat' => $definition['category'], 'desc' => $definition['description'],
                'help' => $definition['help'], 'connected' => $integration !== null, 'error' => $integration?->last_error,
                'fields' => collect($definition['fields'])->map(fn (array $field, string $key): array => [
                    'key' => $key, 'label' => $field['label'], 'placeholder' => $field['placeholder'] ?? '',
                    'secret' => $field['secret'] ?? false, 'options' => $field['options'] ?? null,
                    'isSet' => filled($integration?->config[$key] ?? null),
                    'value' => ($field['secret'] ?? false) ? '' : ($integration?->config[$key] ?? ''),
                ])->values(),
            ];
        })->values();
    }

    /**
     * @param  Collection<int, Monitor>  $monitors
     */
    private function defaultRange(Collection $monitors): Range
    {
        $oldest = $monitors->isEmpty() ? null : CheckRollup::query()
            ->whereIn('monitor_id', $monitors->pluck('id'))
            ->min('slot');

        return Range::covering($oldest === null ? null : (int) $oldest);
    }
}
