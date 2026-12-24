<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Services\Install\EnvironmentFile;
use App\Services\Install\Requirements;
use App\Services\InstanceSettings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\note;
use function Laravel\Prompts\outro;
use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;
use function Laravel\Prompts\warning;

#[Signature('uptimer:install
    {--url= : The address people will open, such as https://uptime.example.com}
    {--db= : sqlite, mysql or pgsql}
    {--db-host= : Database host}
    {--db-port= : Database port}
    {--db-name= : Database name}
    {--db-user= : Database user}
    {--db-password= : Database password}
    {--admin-name= : Name for the admin account}
    {--admin-email= : Email for the admin account}
    {--admin-password= : Password for the admin account}
    {--registration= : "open" or "closed"}')]
#[Description('Set up Uptimer: settings, database and admin account. Safe to run again')]
class InstallCommand extends Command
{
    public function handle(Requirements $requirements, InstanceSettings $settings): int
    {
        intro('Uptimer '.config('uptimer.version'));

        if ($problems = $requirements->problems()) {
            foreach ($problems as $problem) {
                error($problem);
            }

            return self::FAILURE;
        }

        info('This server has everything Uptimer needs.');

        $environment = new EnvironmentFile(app()->environmentFilePath(), base_path('.env.example'));

        // A cached config would hide the settings we are about to write.
        $this->callSilently('config:clear');

        try {
            $isNew = $environment->createIfMissing() || ! $this->isInstalled();
            $this->ensureKey($environment);
            $this->configureUrl($environment, $isNew);

            if (! $this->configureDatabase($environment, $requirements, $isNew)) {
                return self::FAILURE;
            }

            spin(fn () => $this->callSilently('migrate', ['--force' => true]), 'Setting up the database…');
        } catch (Throwable $exception) {
            error($exception->getMessage());

            return self::FAILURE;
        }

        info('The database is ready.');

        $this->configureMail($environment);

        if (! $this->ensureAdmin()) {
            return self::FAILURE;
        }

        $this->configureRegistration($settings, $isNew);
        $this->showNextSteps();

        return self::SUCCESS;
    }

    /**
     * A .env file alone doesn't count: an earlier run may have stopped halfway.
     */
    private function isInstalled(): bool
    {
        try {
            return User::query()->exists();
        } catch (Throwable) {
            return false;
        }
    }

    private function ensureKey(EnvironmentFile $environment): void
    {
        if (filled(config('app.key'))) {
            return;
        }

        $key = 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher')));
        $environment->set(['APP_KEY' => $key]);
        config(['app.key' => $key]);
    }

    private function configureUrl(EnvironmentFile $environment, bool $isNew): void
    {
        $url = $this->option('url');

        if ($url === null && $isNew && $this->input->isInteractive()) {
            $url = text(
                'What address will people open?',
                placeholder: 'https://uptime.example.com',
                required: true,
                validate: fn (string $value) => $this->isUrl($value) ? null : 'Enter a full address, starting with https:// or http://',
                hint: 'Used for the links in alerts.',
            );
        }

        if ($url === null) {
            return;
        }

        if (! $this->isUrl($url)) {
            throw new \InvalidArgumentException('--url must be a full address, starting with https:// or http://');
        }

        $url = rtrim($url, '/');
        $environment->set(['APP_URL' => $url, 'SESSION_SECURE_COOKIE' => str_starts_with($url, 'https://')]);
        config(['app.url' => $url]);
        url()->useOrigin($url);
    }

    private function configureDatabase(EnvironmentFile $environment, Requirements $requirements, bool $isNew): bool
    {
        $drivers = $requirements->databaseDrivers();
        $driver = $this->option('db');

        if ($driver === null && ! $isNew) {
            // Already set up. Keep it if it works.
            return $this->canConnect(config('database.default'));
        }

        if ($driver === null) {
            $driver = $this->input->isInteractive()
                ? select('Which database should Uptimer use?', $drivers, array_key_first($drivers))
                : config('database.default');
        }

        if (! isset($drivers[$driver])) {
            error("This server can’t use “{$driver}”. Choose from: ".implode(', ', array_keys($drivers)));

            return false;
        }

        while (true) {
            $values = $driver === 'sqlite' ? [] : $this->askForDatabase($driver);

            config([
                'database.default' => $driver,
                "database.connections.{$driver}" => [
                    ...config("database.connections.{$driver}"),
                    ...array_combine(
                        array_map(fn (string $key): string => Str::lower(Str::after($key, 'DB_')), array_keys($values)),
                        $values,
                    ),
                ],
            ]);
            DB::purge($driver);

            if ($this->canConnect($driver)) {
                $environment->set(['DB_CONNECTION' => $driver, ...$values]);

                return true;
            }

            if (! $this->input->isInteractive() || $driver === 'sqlite' || ! confirm('Try those details again?')) {
                return false;
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function askForDatabase(string $driver): array
    {
        $current = config("database.connections.{$driver}");
        $ask = fn (string $option, string $label, string $default, string $hint = ''): string => $this->option($option)
            ?? ($this->input->isInteractive() ? text($label, default: $default, required: true, hint: $hint) : $default);

        return [
            'DB_HOST' => $ask('db-host', 'Database host', $current['host'] === '127.0.0.1' ? 'localhost' : $current['host'], 'On cPanel this is almost always localhost.'),
            'DB_PORT' => $ask('db-port', 'Database port', (string) $current['port']),
            'DB_DATABASE' => $ask('db-name', 'Database name', $current['database'] === 'laravel' ? '' : $current['database'], hint: 'cPanel adds your username in front, like myuser_uptimer.'),
            'DB_USERNAME' => $ask('db-user', 'Database user', $current['username'] === 'root' ? '' : $current['username']),
            'DB_PASSWORD' => $this->option('db-password') ?? ($this->input->isInteractive() ? password('Database password') : (string) $current['password']),
        ];
    }

    private function canConnect(string $driver): bool
    {
        try {
            if ($driver === 'sqlite') {
                $file = config('database.connections.sqlite.database');

                if ($file !== ':memory:' && ! file_exists($file)) {
                    touch($file);
                    chmod($file, 0600);
                }
            }

            DB::connection($driver)->getPdo();

            return true;
        } catch (Throwable $exception) {
            error('Could not connect to the database: '.$exception->getMessage());

            return false;
        }
    }

    private function configureMail(EnvironmentFile $environment): void
    {
        if (! $this->input->isInteractive() || config('mail.default') !== 'log') {
            return;
        }

        $mailer = select('How should Uptimer send email alerts?', [
            'smtp' => 'SMTP: a mailbox on your host, or a mail service',
            'sendmail' => 'The server’s own mail program',
            'log' => 'Set this up later',
        ], 'smtp');

        if ($mailer === 'log') {
            warning('Email alerts won’t be delivered until you set MAIL_MAILER in .env.');

            return;
        }

        $values = ['MAIL_MAILER' => $mailer];

        if ($mailer === 'smtp') {
            $values['MAIL_HOST'] = text('SMTP host', placeholder: 'mail.example.com', required: true);
            $values['MAIL_PORT'] = text('SMTP port', default: '465', required: true);
            $values['MAIL_SCHEME'] = $values['MAIL_PORT'] === '465' ? 'smtps' : 'smtp';
            $values['MAIL_USERNAME'] = text('SMTP username', placeholder: 'alerts@example.com');
            $values['MAIL_PASSWORD'] = password('SMTP password');
        }

        $values['MAIL_FROM_ADDRESS'] = text(
            'Send alerts from which address?',
            default: filter_var($values['MAIL_USERNAME'] ?? '', FILTER_VALIDATE_EMAIL) ? $values['MAIL_USERNAME'] : '',
            required: true,
            validate: fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.',
        );

        $environment->set($values);
        info('Mail settings saved. Send yourself a test from Integrations → Email.');
    }

    private function ensureAdmin(): bool
    {
        if ($this->option('admin-email') === null && User::where('role', Role::Admin)->exists()) {
            note('This install already has an admin. Run “php artisan uptimer:admin” to add one or reset a password.');

            return true;
        }

        return $this->call('uptimer:admin', array_filter([
            '--name' => $this->option('admin-name'),
            '--email' => $this->option('admin-email'),
            '--password' => $this->option('admin-password'),
            '--no-interaction' => ! $this->input->isInteractive(),
        ])) === self::SUCCESS;
    }

    private function configureRegistration(InstanceSettings $settings, bool $isNew): void
    {
        $choice = $this->option('registration');

        if ($choice === null && $isNew && $this->input->isInteractive()) {
            $choice = confirm('Let other people sign up on this server?', default: false, hint: 'You can change this later on the Admin page.')
                ? 'open' : 'closed';
        }

        if ($choice !== null) {
            $settings->save(['registration_open' => $choice === 'open']);
        }
    }

    private function showNextSteps(): void
    {
        $quote = fn (string $path): string => str_contains($path, ' ') ? escapeshellarg($path) : $path;
        $command = sprintf('%s %s schedule:run >> /dev/null 2>&1', $quote(PHP_BINARY), $quote(base_path('artisan')));

        note(implode("\n", [
            'One step left. Add this cron job so that checks run:',
            '',
            "  * * * * * {$command}",
            '',
            'On cPanel: open Cron Jobs, choose “Once Per Minute”, and paste the part after the stars.',
        ]));

        outro('Then open '.config('app.url').' and log in.');
    }

    private function isUrl(string $value): bool
    {
        return preg_match('#^https?://[^\s/]+#i', $value) === 1;
    }
}
