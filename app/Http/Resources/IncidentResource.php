<?php

namespace App\Http\Resources;

use App\Models\Incident;
use App\Models\IncidentUpdate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Incident */
class IncidentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'monitor_id' => $this->monitor->public_id,
            'title' => $this->title,
            'impact' => $this->impact->value,
            'cause' => $this->cause,
            'started_at' => $this->started_at->toIso8601String(),
            'acknowledged_at' => $this->acknowledged_at?->toIso8601String(),
            'recovered_at' => $this->recovered_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'updates' => $this->updates->map(fn (IncidentUpdate $update): array => [
                'status' => $update->status->value,
                'body' => $update->body,
                'created_at' => $update->created_at->toIso8601String(),
            ]),
        ];
    }
}
