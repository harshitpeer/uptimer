<?php

namespace App\Services\Install;

class Requirements
{
    private const EXTENSIONS = ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl', 'pdo', 'session', 'tokenizer', 'xml'];

    /**
     * What stands in the way of running Uptimer here. Empty means all good.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        if (PHP_VERSION_ID < 80401) {
            $problems[] = 'Uptimer needs PHP 8.4.1 or newer. This is PHP '.PHP_VERSION.'.';
        }

        foreach (self::EXTENSIONS as $extension) {
            if (! extension_loaded($extension)) {
                $problems[] = "The PHP extension “{$extension}” is missing. On cPanel, turn it on under Select PHP Version.";
            }
        }

        if ($this->databaseDrivers() === []) {
            $problems[] = 'No database driver found. Turn on pdo_mysql, pdo_sqlite or pdo_pgsql.';
        }

        foreach (['storage', 'storage/framework', 'storage/logs', 'bootstrap/cache'] as $folder) {
            if (! is_writable(base_path($folder))) {
                $problems[] = "The folder {$folder} is not writable. Try: chmod -R 775 storage bootstrap/cache";
            }
        }

        return $problems;
    }

    /**
     * @return array<string, string>
     */
    public function databaseDrivers(): array
    {
        return array_filter([
            'sqlite' => 'SQLite: one file, nothing to set up',
            'mysql' => 'MySQL or MariaDB: best for cPanel and shared hosting',
            'pgsql' => 'PostgreSQL',
        ], fn (string $driver): bool => extension_loaded("pdo_{$driver}"), ARRAY_FILTER_USE_KEY);
    }
}
