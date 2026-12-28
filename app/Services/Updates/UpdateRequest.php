<?php

namespace App\Services\Updates;

use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

/**
 * An update asked for in the browser and carried out by cron. A web request
 * may be cut off halfway, and often runs as a user who can't replace files.
 *
 * What it remembers is in the cache, which finishing an update clears.
 */
class UpdateRequest
{
    private const CACHE_KEY = 'uptimer:update-request';

    public function __construct(private ReleaseFeed $releases, private Updater $updater) {}

    /**
     * What to tell admins, or null when they have the latest version.
     *
     * @return array{release: Release, instructions: string|null, needs_backup: bool, status: string|null, error: string|null}|null
     */
    public function notice(): ?array
    {
        $release = $this->releases->available();

        return $release === null ? null : [
            'release' => $release,
            'instructions' => $this->updater->managedElsewhere(),
            'needs_backup' => ! $this->updater->canBackUpDatabase(),
            ...$this->state(),
        ];
    }

    /**
     * @return array{status: 'waiting'|'running'|'failed'|null, error: string|null}
     */
    public function state(): array
    {
        $state = Cache::get(self::CACHE_KEY);

        return ['status' => $state['status'] ?? null, 'error' => $state['error'] ?? null];
    }

    public function isUnderway(): bool
    {
        return in_array($this->state()['status'], ['waiting', 'running'], true);
    }

    public function make(Release $release): void
    {
        $this->remember('waiting', $release->version);
    }

    /**
     * For cron: carry out the update someone asked for.
     *
     * @return bool whether the files were replaced. The process must then end,
     *              because the classes on disk belong to another version.
     */
    public function run(): bool
    {
        $request = Cache::get(self::CACHE_KEY);

        if (($request['status'] ?? null) !== 'waiting' || $this->updater->isPending() || ! $this->updater->lock()) {
            return false;
        }

        $version = $request['version'];
        $this->remember('running', $version);

        try {
            if ($problem = $this->updater->problem()) {
                throw new RuntimeException($problem);
            }

            $release = $this->releases->find($version);
            $this->updater->install($this->updater->download($release), $release);
        } catch (Throwable $exception) {
            report($exception);
            $this->remember('failed', $version, $exception->getMessage());

            return false;
        } finally {
            $this->updater->unlock();
        }

        // Where this isn't allowed, the next run of cron finishes the update.
        $this->updater->finishInNewProcess();

        return true;
    }

    /**
     * Forgotten after a while, so that a process that was killed doesn't block the next try.
     */
    private function remember(string $status, string $version, ?string $error = null): void
    {
        Cache::put(self::CACHE_KEY, compact('status', 'version', 'error'), $status === 'failed' ? now()->addDay() : now()->addMinutes(15));
    }
}
