<?php

namespace App\Console\Commands;

use App\Services\Updates\Release;
use App\Services\Updates\ReleaseFeed;
use App\Services\Updates\Updater;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;
use Throwable;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\note;
use function Laravel\Prompts\spin;

/**
 * Once the updater has run, messages go through the command's own output:
 * the commands it calls leave Laravel Prompts writing to theirs.
 */
#[Signature('uptimer:update
    {--to= : A specific newer version, such as 1.2.0. Left out, the latest}
    {--backed-up : Confirm that you have a backup of your MySQL or PostgreSQL database}
    {--finish : Finish an update whose files are already in place}')]
#[Description('Update Uptimer to the latest version')]
class UpdateCommand extends Command
{
    public function handle(Updater $updater, ReleaseFeed $releases): int
    {
        if (! $updater->isPending() && $this->option('finish')) {
            info('There is no update to finish.');

            return self::SUCCESS;
        }

        if (! $updater->isPending() && $problem = $updater->problem()) {
            error($problem);

            return self::FAILURE;
        }

        if (! $updater->lock()) {
            error('Another update is running. Wait for it to end.');

            return self::FAILURE;
        }

        try {
            return $updater->isPending() ? $this->finish($updater) : $this->update($updater, $releases);
        } finally {
            $updater->unlock();
        }
    }

    private function update(Updater $updater, ReleaseFeed $releases): int
    {
        $current = config('uptimer.version');
        intro("Uptimer {$current}");

        try {
            $release = $this->option('to') ? $releases->find($this->option('to')) : $releases->latest();
        } catch (Throwable $exception) {
            error($exception instanceof RequestException && $exception->response->notFound()
                ? 'That version does not exist.'
                : 'Could not get the release from GitHub: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (! $release->isNewerThan($current)) {
            if ($this->option('to') && $release->version !== $current) {
                error("Version {$release->version} is older than yours. To go back, see “Updating” in the README.");

                return self::FAILURE;
            }

            info('You already have this version. Nothing to do.');

            return self::SUCCESS;
        }

        info("Version {$release->version} is available. What changed: {$release->notesUrl}");

        if (! $this->isConfirmed($updater, $release)) {
            return self::FAILURE;
        }

        try {
            $newFiles = spin(fn (): string => $updater->download($release), 'Downloading…');
            note('Installing. Checks pause for a moment.');
            $backup = $updater->install($newFiles, $release);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());
            $this->components->info("Uptimer {$current} is still installed.");

            return self::FAILURE;
        }

        // The files now belong to the new version. Do as little as possible from here.
        $updater->unlock();
        $exitCode = $updater->finishInNewProcess();

        if ($exitCode === null) {
            $this->line("  The new files are in place. Cron finishes the update within a minute. Backup: {$backup}");

            return self::SUCCESS;
        }

        return $exitCode;
    }

    private function isConfirmed(Updater $updater, Release $release): bool
    {
        $needsBackup = ! $updater->canBackUpDatabase() && ! $this->option('backed-up');

        if (! $this->input->isInteractive()) {
            if ($needsBackup) {
                error('Back up your database first, then run this again with --backed-up.');
            }

            return ! $needsBackup;
        }

        if ($needsBackup && ! confirm('Uptimer can’t back up this type of database itself. Do you have a backup?', default: false)) {
            note('Make one first, for example with phpMyAdmin or your host’s backup tool.');

            return false;
        }

        return confirm("Update to {$release->version} now?");
    }

    private function finish(Updater $updater): int
    {
        $backup = $updater->pendingBackup();

        try {
            $updater->finish();
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());
            $this->line('  The new files are in place, but the update isn’t finished. Uptimer stays in maintenance mode.');
            $this->line('  Cron tries again every minute. To try now, run: php artisan uptimer:update --finish');
            $this->line("  Backup: {$backup}");

            return self::FAILURE;
        }

        $this->components->info('Uptimer is now on version '.config('uptimer.version').'.');
        $this->line("  Backup of the old version: {$backup}");

        return self::SUCCESS;
    }
}
