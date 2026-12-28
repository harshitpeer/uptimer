<?php

namespace App\Models;

use App\Enums\MonitorStatus;
use Database\Factories\MonitorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'url', 'group_name', 'interval', 'threshold_ms', 'channels', 'is_public'])]
class Monitor extends Model
{
    /** @use HasFactory<MonitorFactory> */
    use HasFactory, HasUlids;

    public const HUES = ['blue', 'violet', 'teal', 'amber', 'rose', 'green', 'orange', 'slate'];

    protected $attributes = [
        'status' => 'pending',
        'interval' => 60,
        'is_public' => true,
        'is_paused' => false,
        'failure_streak' => 0,
        'slow_streak' => 0,
        'next_check_at' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (Monitor $monitor): void {
            $monitor->hue ??= self::HUES[crc32($monitor->name) % count(self::HUES)];
        });
    }

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['public_id'];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return HasMany<Check, $this>
     */
    public function checks(): HasMany
    {
        return $this->hasMany(Check::class);
    }

    /**
     * @return HasMany<CheckRollup, $this>
     */
    public function rollups(): HasMany
    {
        return $this->hasMany(CheckRollup::class);
    }

    /**
     * @return HasMany<Incident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    /**
     * @return HasOne<Incident, $this>
     */
    public function openIncident(): HasOne
    {
        return $this->hasOne(Incident::class)->whereNull('resolved_at')->latestOfMany();
    }

    public function host(): string
    {
        return preg_replace('/^www\./', '', (string) parse_url($this->url, PHP_URL_HOST));
    }

    public function usesTls(): bool
    {
        return str_starts_with(strtolower($this->url), 'https://');
    }

    /**
     * What to show people: "paused" wins over whatever was measured last.
     */
    public function displayStatus(): string
    {
        return $this->is_paused ? 'paused' : $this->status->value;
    }

    public function sslDaysLeft(): ?int
    {
        return $this->ssl_expires_at === null
            ? null
            : (int) floor(now()->diffInDays($this->ssl_expires_at, absolute: false));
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
            'channels' => 'array',
            'interval' => 'integer',
            'threshold_ms' => 'integer',
            'is_public' => 'boolean',
            'is_paused' => 'boolean',
            'paused_until' => 'datetime',
            'failure_streak' => 'integer',
            'slow_streak' => 'integer',
            'streak_started_at' => 'integer',
            'next_check_at' => 'integer',
            'last_checked_at' => 'integer',
            'last_response_ms' => 'integer',
            'ssl_expires_at' => 'datetime',
            'ssl_warned_days' => 'integer',
        ];
    }
}
