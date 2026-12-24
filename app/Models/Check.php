<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['checked_at', 'status', 'http_status', 'response_ms', 'error'])]
class Check extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<Monitor, $this>
     */
    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => MonitorStatus::class,
            'checked_at' => 'integer',
            'http_status' => 'integer',
            'response_ms' => 'integer',
        ];
    }
}
