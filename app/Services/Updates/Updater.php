<?php

namespace App\Services\Updates;

use FilesystemIterator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Replaces this install's files with those of another release.
 *
 * It works in two halves. install() runs in the old version and swaps the
 * files. finish() must run in a new PHP process, so that the new version's
 * code does the migrating. The command starts that process itself where the
 * host allows it; otherwise cron does it within a minute.
 */
class Updater
{
    /**
     * Folders that hold nothing but Uptimer's own files. They are swapped
     * whole, so files a release no longer has disappear too. Everything else
     * is replaced file by file.
     */
    private const OWN_FOLDERS = [
        'app', 'config', 'resources', 'routes', 'vendor', 'public/assets',
        'database/factories', 'database/migrations', 'database/seeders',
    ];

    private const BACKUPS_TO_KEEP = 2;

    /** @var resource|null */
    private $lock = null;

    private string $root;

    public function __construct(?string $root = null)
    {
        $this->root = $root ?? base_path();
    }

    /**
     * Why this install can't update itself, or null when it can.
     */
    public function problem(): ?string
    {
        if ($instructions = $this->managedElsewhere()) {
            return $instructions;
        }

        if (! extension_loaded('zip')) {
            return 'The PHP extension “zip” is missing. Turn it on, or update by hand as described in the README.';
        }

        foreach (['', '/bootstrap', '/bootstrap/cache', '/database', '/public', '/storage/app'] as $folder) {
            if (! is_writable($this->root.$folder)) {
                return "{$this->root}{$folder} is not writable. Run this as the user who owns Uptimer’s files.";
            }
        }

        return null;
    }

    /**
     * How to update an install that Docker or Git looks after, or null for any other.
     */
    public function managedElsewhere(): ?string
    {
        if (config('uptimer.docker')) {
            return 'In Docker, update on the host instead: extract the new uptimer.zip over the old files, then run “docker compose up -d --build”.';
        }

        if (file_exists($this->root.'/.git')) {
            return 'This copy was installed with Git, so update it with Git. See “Updating” in the README.';
        }

        return null;
    }

    public function canBackUpDatabase(): bool
    {
        return DB::connection()->getDriverName() === 'sqlite';
    }

    /**
     * Only one update may run at a time. The lock goes away with the process.
     */
    public function lock(): bool
    {
        File::ensureDirectoryExists($this->workFolder(), 0700);
        $this->lock = fopen($this->workFolder().'/lock', 'c');

        return flock($this->lock, LOCK_EX | LOCK_NB);
    }

    public function unlock(): void
    {
        if ($this->lock !== null) {
            flock($this->lock, LOCK_UN);
            fclose($this->lock);
            $this->lock = null;
        }
    }

    /**
     * Download a release and check it. Nothing in use is touched yet.
     *
     * @return string the folder with the new files
     */
    public function download(Release $release): string
    {
        if ($release->zipUrl === null || $release->sha256 === null) {
            throw new RuntimeException("Version {$release->version} has no uptimer.zip that can be verified.");
        }

        $zipPath = $this->workFolder().'/uptimer.zip';
        $target = $this->workFolder().'/new';
        File::deleteDirectory($target);

        Http::connectTimeout(10)->timeout(600)
            ->withUserAgent('Uptimer/'.config('uptimer.version'))
            ->sink($zipPath)
            ->get($release->zipUrl)
            ->throw();

        if (! hash_equals($release->sha256, (string) hash_file('sha256', $zipPath))) {
            File::delete($zipPath);

            throw new RuntimeException('The download is damaged: its checksum doesn’t match the release. Try again.');
        }

        $zip = new ZipArchive;

        if ($zip->open($zipPath) !== true || ! $zip->extractTo($target)) {
            throw new RuntimeException('Could not extract uptimer.zip. Is the disk full?');
        }

        $zip->close();
        File::delete($zipPath);

        $folder = $target.'/uptimer';
        $this->checkFiles($folder, $release);

        return $folder;
    }

    /**
     * Back up, then swap the files. If anything fails, the old files go back.
     *
     * @return string the folder with the backup
     */
    public function install(string $newFiles, Release $release): string
    {
        $wasDown = app()->isDownForMaintenance();
        $backup = storage_path('app/backups/'.now()->format('Ymd-His').'-v'.config('uptimer.version'));

        try {
            if (! $wasDown) {
                // Prerendered, so visitors get this page without touching the files being swapped.
                Artisan::call('down', ['--render' => 'errors::503', '--retry' => 60, '--refresh' => 30]);
            }

            // Let checks that are already running come to an end.
            Artisan::call('schedule:interrupt');
            Sleep::for(5)->seconds();

            $this->backUp($backup);
            $this->keepHostSettings($newFiles);
            $this->swap($newFiles, $backup.'/files', [
                'version' => $release->version,
                'backup' => $backup,
                'was_down' => $wasDown,
            ]);
        } catch (Throwable $exception) {
            if (! $wasDown) {
                Artisan::call('up');
            }

            throw $exception;
        }

        return $backup;
    }

    /**
     * Start the second half in a new process. Uses plain PHP only, because
     * the classes on disk now belong to another version.
     *
     * @return int|null the exit code, or null when this host doesn't allow it
     */
    public function finishInNewProcess(): ?int
    {
        if (! function_exists('proc_open') || ! function_exists('proc_close') || PHP_BINARY === '') {
            return null;
        }

        $process = @proc_open(
            [PHP_BINARY, $this->root.'/artisan', 'uptimer:update', '--finish', '--no-interaction'],
            [], // Shares this process's output.
            $pipes,
            $this->root,
        );

        return is_resource($process) ? proc_close($process) : null;
    }

    public function isPending(): bool
    {
        return is_file($this->pendingPath());
    }

    /**
     * Where the backup of the unfinished update is.
     */
    public function pendingBackup(): ?string
    {
        return $this->pending()['backup'] ?? null;
    }

    /**
     * The second half, run by the new version: update the database and reopen.
     */
    public function finish(): void
    {
        $pending = $this->pending();

        if (Artisan::call('migrate', ['--force' => true]) !== 0) {
            throw new RuntimeException('The database could not be updated: '.trim(Artisan::output()));
        }

        Artisan::call('optimize:clear');

        if (! ($pending['was_down'] ?? false)) {
            Artisan::call('up');
        }

        File::delete($this->pendingPath());
        File::deleteDirectory($this->workFolder().'/new');
        $this->pruneBackups();
    }

    /**
     * For cron, which finishes the update where PHP may not start processes.
     */
    public function finishIfPending(): void
    {
        if (! $this->isPending() || ! $this->lock()) {
            return;
        }

        try {
            // It may have been finished while we were getting the lock.
            if ($this->isPending()) {
                $this->finish();
            }
        } finally {
            $this->unlock();
        }
    }

    private function checkFiles(string $folder, Release $release): void
    {
        $config = is_file($folder.'/config/uptimer.php') ? (string) file_get_contents($folder.'/config/uptimer.php') : '';

        if (! str_contains($config, "'version' => '{$release->version}'") || ! is_file($folder.'/vendor/autoload.php') || ! is_file($folder.'/artisan')) {
            throw new RuntimeException("The download doesn’t contain a complete Uptimer {$release->version}.");
        }

        $platformCheck = $folder.'/vendor/composer/platform_check.php';

        if (is_file($platformCheck)
            && preg_match('/PHP_VERSION_ID >= (\d+)/', (string) file_get_contents($platformCheck), $match) === 1
            && (int) $match[1] > PHP_VERSION_ID) {
            $needed = intdiv((int) $match[1], 10000).'.'.intdiv((int) $match[1] % 10000, 100).'.'.((int) $match[1] % 100);

            throw new RuntimeException("Uptimer {$release->version} needs PHP {$needed} or newer. This is PHP ".PHP_VERSION.'.');
        }
    }

    private function backUp(string $folder): void
    {
        File::ensureDirectoryExists($folder, 0700);

        if (is_file($this->root.'/.env')) {
            File::copy($this->root.'/.env', $folder.'/.env');
            chmod($folder.'/.env', 0600);
        }

        if ($this->canBackUpDatabase()) {
            // Unlike copying the file, this includes what is still in the write-ahead log.
            DB::statement('VACUUM INTO ?', [$folder.'/database.sqlite']);
            chmod($folder.'/database.sqlite', 0600);
        }
    }

    /**
     * cPanel stores the chosen PHP version in .htaccess. Without it, the site
     * would fall back to the server's default PHP.
     */
    private function keepHostSettings(string $newFiles): void
    {
        foreach (['/.htaccess', '/public/.htaccess'] as $file) {
            if (is_file($this->root.$file) && is_file($newFiles.$file)
                && preg_match('/^# php -- BEGIN cPanel-generated handler.*?^# php -- END cPanel-generated handler[^\n]*$/ms', (string) file_get_contents($this->root.$file), $match) === 1) {
                File::append($newFiles.$file, "\n{$match[0]}\n");
            }
        }
    }

    /**
     * Everything that can be prepared is done before the first file moves.
     * From then on this uses plain PHP functions only: "vendor" is one of the
     * folders being replaced, so no new class may be loaded.
     *
     * @param  array{version: string, backup: string, was_down: bool}  $pending
     */
    private function swap(string $newFiles, string $oldFiles, array $pending): void
    {
        $paths = $this->pathsToReplace($newFiles);
        $pendingPath = $this->pendingPath();
        $pendingJson = json_encode($pending, JSON_THROW_ON_ERROR);
        $moved = [];

        foreach ($paths as $path) {
            File::ensureDirectoryExists(dirname($oldFiles.'/'.$path));
            File::ensureDirectoryExists(dirname($this->root.'/'.$path));
        }

        try {
            foreach ($paths as $path) {
                foreach ([[$this->root.'/'.$path, $oldFiles.'/'.$path], [$newFiles.'/'.$path, $this->root.'/'.$path]] as [$from, $to]) {
                    if (! file_exists($from)) {
                        continue;
                    }

                    if (! @rename($from, $to)) {
                        throw new RuntimeException("Could not replace {$path}. Check the permissions of Uptimer’s files. Nothing was changed.");
                    }

                    $moved[] = [$from, $to];
                }
            }

            // These list the old version's packages and would stop the new one from starting.
            foreach (glob($this->root.'/bootstrap/cache/*.php') ?: [] as $cached) {
                @unlink($cached);
            }

            if (@file_put_contents($pendingPath, $pendingJson) !== strlen($pendingJson)) {
                throw new RuntimeException("Could not write {$pendingPath}. Nothing was changed.");
            }
        } catch (Throwable $exception) {
            @unlink($pendingPath);

            foreach (array_reverse($moved) as [$from, $to]) {
                @rename($to, $from);
            }

            throw $exception;
        }
    }

    /**
     * @return list<string> relative to the install folder
     */
    private function pathsToReplace(string $newFiles): array
    {
        $paths = array_values(array_filter(
            self::OWN_FOLDERS,
            fn (string $folder): bool => is_dir($newFiles.'/'.$folder) || is_dir($this->root.'/'.$folder),
        ));

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($newFiles, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = substr($file->getPathname(), strlen($newFiles) + 1);

            // Data and settings are never part of a release, but make sure of it.
            if ($path !== '.env' && ! str_starts_with($path, 'storage/')
                && ! array_any(self::OWN_FOLDERS, fn (string $folder): bool => str_starts_with($path, $folder.'/'))) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    private function pruneBackups(): void
    {
        $backups = glob(storage_path('app/backups/*-v*'), GLOB_ONLYDIR) ?: [];
        rsort($backups);

        foreach (array_slice($backups, self::BACKUPS_TO_KEEP) as $backup) {
            File::deleteDirectory($backup);
        }
    }

    /**
     * @return array{version?: string, backup?: string, was_down?: bool}
     */
    private function pending(): array
    {
        return $this->isPending() ? (json_decode((string) file_get_contents($this->pendingPath()), true) ?? []) : [];
    }

    private function pendingPath(): string
    {
        return $this->workFolder().'/pending.json';
    }

    private function workFolder(): string
    {
        return storage_path('app/updates');
    }
}
