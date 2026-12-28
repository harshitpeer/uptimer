<?php

namespace App\Services\Updates;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Asks GitHub which versions of Uptimer exist. The daily answer is cached, so
 * pages never wait for GitHub.
 */
class ReleaseFeed
{
    private const CACHE_KEY = 'uptimer:latest-release';

    /**
     * The newer version to tell admins about, if the last check found one.
     */
    public function available(): ?Release
    {
        $latest = $this->isEnabled() ? Cache::get(self::CACHE_KEY) : null;

        if ($latest === null) {
            return null;
        }

        $release = new Release($latest['version'], $latest['notes_url']);

        return $release->isNewerThan(config('uptimer.version')) ? $release : null;
    }

    /**
     * Look for a new version, unless that already happened in the last day.
     */
    public function refreshIfStale(): void
    {
        if (! $this->isEnabled() || (Cache::get(self::CACHE_KEY)['checked_at'] ?? 0) > now()->subDay()->timestamp) {
            return;
        }

        try {
            $this->refresh();
        } catch (ConnectionException|RequestException|RuntimeException) {
            // A server without internet access is fine. The next hour tries again.
        }
    }

    public function refresh(): void
    {
        $release = $this->latest();

        // Kept longer than a day so that the notice stays up between checks.
        Cache::put(self::CACHE_KEY, [
            'version' => $release->version,
            'notes_url' => $release->notesUrl,
            'checked_at' => now()->timestamp,
        ], now()->addWeek());
    }

    public function latest(): Release
    {
        return $this->fetch('releases/latest');
    }

    public function find(string $version): Release
    {
        return $this->fetch('releases/tags/v'.rawurlencode(ltrim($version, 'v')));
    }

    public function isEnabled(): bool
    {
        return config('uptimer.update_check') && $this->repository() !== null;
    }

    private function fetch(string $path): Release
    {
        $repository = $this->repository()
            ?? throw new RuntimeException('UPTIMER_REPOSITORY is not a GitHub address, so there is nowhere to get updates from.');

        return Release::fromGitHub(
            Http::connectTimeout(5)
                ->timeout(15)
                ->withUserAgent('Uptimer/'.config('uptimer.version'))
                ->accept('application/vnd.github+json')
                ->get("https://api.github.com/repos/{$repository}/{$path}")
                ->throw()
                ->json() ?? [],
        );
    }

    /**
     * @return string|null such as "harshitpeer/uptimer"
     */
    private function repository(): ?string
    {
        return preg_match('#^https://github\.com/([\w.-]+/[\w.-]+?)(?:\.git)?/?$#', (string) config('uptimer.repository'), $match) === 1
            ? $match[1]
            : null;
    }
}
