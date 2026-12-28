<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * What the admin of this install has set. Anything not saved yet falls back
 * to config('uptimer.defaults').
 */
class InstanceSettings
{
    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function registrationOpen(): bool
    {
        return (bool) $this->all()['registration_open'];
    }

    public function verifyEmail(): bool
    {
        return (bool) $this->all()['verify_email'];
    }

    public function workspaceLimit(): int
    {
        return (int) $this->all()['workspace_limit'];
    }

    public function monitorLimit(): int
    {
        return (int) $this->all()['monitor_limit'];
    }

    public function minInterval(): int
    {
        return (int) $this->all()['min_interval'];
    }

    public function historyDays(): int
    {
        return (int) $this->all()['history_days'];
    }

    public function allowPrivateTargets(): bool
    {
        return (bool) $this->all()['allow_private_targets'];
    }

    /**
     * @return array{registration_open: bool, verify_email: bool, workspace_limit: int, monitor_limit: int, min_interval: int, history_days: int, allow_private_targets: bool}
     */
    public function all(): array
    {
        return $this->values ??= [
            ...config('uptimer.defaults'),
            ...DB::table('settings')->pluck('value', 'key')
                ->map(fn (string $value): mixed => json_decode($value, true))
                ->only(array_keys(config('uptimer.defaults')))
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values): void
    {
        $rows = collect($values)
            ->only(array_keys(config('uptimer.defaults')))
            ->map(fn (mixed $value, string $key): array => ['key' => $key, 'value' => json_encode($value)])
            ->values()
            ->all();

        DB::table('settings')->upsert($rows, ['key'], ['value']);

        $this->values = null;
    }

    /**
     * The intervals people may pick on this install.
     *
     * @return array<int, string>
     */
    public function intervals(): array
    {
        return array_filter(
            config('uptimer.intervals'),
            fn (int $seconds): bool => $seconds >= $this->minInterval(),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
