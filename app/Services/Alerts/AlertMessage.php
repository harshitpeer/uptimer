<?php

namespace App\Services\Alerts;

use App\Enums\AlertType;

/**
 * One alert, written once and rendered by each channel in its own format.
 */
final readonly class AlertMessage
{
    public function __construct(
        public AlertType $type,
        public string $title,
        public string $body,
        public string $workspace,
        public string $url,
        public int $occurredAt,
        public ?string $monitorId = null,
        public ?string $monitorName = null,
        public ?string $monitorUrl = null,
        public ?string $incidentId = null,
        public ?string $cause = null,
    ) {}

    /**
     * The body sent to webhooks.
     *
     * @return array<string, mixed>
     */
    public function toPayload(): array
    {
        return [
            'event' => $this->type->value,
            'title' => $this->title,
            'message' => $this->body,
            'cause' => $this->cause,
            'occurred_at' => gmdate(DATE_ATOM, $this->occurredAt),
            'url' => $this->url,
            'workspace' => $this->workspace,
            'incident_id' => $this->incidentId,
            'monitor' => $this->monitorId === null ? null : [
                'id' => $this->monitorId,
                'name' => $this->monitorName,
                'url' => $this->monitorUrl,
            ],
        ];
    }

    /**
     * Groups an outage and its recovery together in on-call tools.
     */
    public function dedupeKey(): string
    {
        return 'uptimer-'.($this->incidentId ?? $this->type->value.'-'.($this->monitorId ?? 'test'));
    }
}
