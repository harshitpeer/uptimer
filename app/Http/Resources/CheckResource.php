<?php

namespace App\Http\Resources;

use App\Models\Check;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin Check */
class CheckResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'checked_at' => Carbon::createFromTimestamp($this->checked_at)->toIso8601String(),
            'status' => $this->status->value,
            'http_status' => $this->http_status,
            'response_ms' => $this->response_ms,
            'error' => $this->error,
        ];
    }
}
