<?php

namespace App\Http\Resources;

use App\Models\Monitor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin Monitor */
class MonitorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'name' => $this->name,
            'url' => $this->url,
            'group' => $this->group_name,
            'status' => $this->displayStatus(),
            'paused_until' => $this->paused_until?->toIso8601String(),
            'interval' => $this->interval,
            'threshold_ms' => $this->threshold_ms,
            'channels' => $this->channels,
            'is_public' => $this->is_public,
            'last_response_ms' => $this->last_response_ms,
            'last_checked_at' => $this->last_checked_at ? Carbon::createFromTimestamp($this->last_checked_at)->toIso8601String() : null,
            'certificate_expires_at' => $this->ssl_expires_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
