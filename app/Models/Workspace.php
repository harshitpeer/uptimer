<?php

namespace App\Models;

use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'slug', 'default_interval', 'timezone', 'status_page_enabled', 'status_domain',
    'degraded_threshold_ms', 'realert_after_minutes', 'notify_email', 'notify_slack', 'notify_sms',
    'weekly_digest', 'escalation_policy',
])]
class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;

    protected $attributes = [
        'degraded_threshold_ms' => 3000,
    ];

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * @return HasMany<Monitor, $this>
     */
    public function monitors(): HasMany
    {
        return $this->hasMany(Monitor::class);
    }

    /**
     * @return HasManyThrough<Incident, Monitor, $this>
     */
    public function incidents(): HasManyThrough
    {
        return $this->hasManyThrough(Incident::class, Monitor::class);
    }

    /**
     * @return HasMany<Integration, $this>
     */
    public function integrations(): HasMany
    {
        return $this->hasMany(Integration::class);
    }

    /**
     * @return HasMany<Subscriber, $this>
     */
    public function subscribers(): HasMany
    {
        return $this->hasMany(Subscriber::class);
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 22, '');
        $base = trim(strlen($base) < 3 ? "status-{$base}" : $base, '-');
        $slug = $base;

        while (self::where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }

    public function statusUrl(): string
    {
        return $this->status_domain
            ? 'https://'.$this->status_domain
            : route('status.show', $this->slug);
    }

    /**
     * Groups to offer even while no monitor is in them.
     *
     * @return list<string>
     */
    public function offeredGroups(): array
    {
        return $this->group_names ?? [];
    }

    /**
     * The later steps of the escalation policy. Step one is always the
     * monitor's own channels, straight away.
     *
     * @return list<array{after: int, channels: list<string>}>
     */
    public function escalationSteps(): array
    {
        return $this->escalation_policy ?? [
            ['after' => 5, 'channels' => ['email']],
            ['after' => 10, 'channels' => ['sms', 'pagerduty']],
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_interval' => 'integer',
            'status_page_enabled' => 'boolean',
            'degraded_threshold_ms' => 'integer',
            'realert_after_minutes' => 'integer',
            'notify_email' => 'boolean',
            'notify_slack' => 'boolean',
            'notify_sms' => 'boolean',
            'weekly_digest' => 'boolean',
            'digest_sent_at' => 'datetime',
            'escalation_policy' => 'array',
            'group_names' => 'array',
        ];
    }
}
